<?php

namespace Creagia\LaravelRedsys\Controllers;

use Creagia\LaravelRedsys\Exceptions\LocalGatewayNotAvailable;
use Creagia\Redsys\RedsysFakeGateway;
use Creagia\Redsys\RedsysNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Http;

class RedsysLocalGatewayController
{
    public function index(Request $request): View
    {
        $this->ensureLocalGatewayIsEnabled();

        $params = json_decode(urldecode(base64_decode(strtr($request->Ds_MerchantParameters, '-_', '+/'))), true);

        return view('redsys::localGateway', [
            'originalPost' => $request->all(),
            'params' => $params,
        ]);
    }

    public function post(Request $request): RedirectResponse|Redirector
    {
        $this->ensureLocalGatewayIsEnabled();

        $params = json_decode(urldecode(base64_decode(strtr($request->get('Ds_MerchantParameters'), '-_', '+/'))), true);
        $authorised = RedsysNotification::isAuthorisedCode((int) $request->responseCode);

        $fakeGateway = new RedsysFakeGateway(
            $request->all(),
            config('redsys.tpv.key'),
        );

        if (isset($params['DS_MERCHANT_MERCHANTURL'])) {
            Http::withoutVerifying()
                ->post($params['DS_MERCHANT_MERCHANTURL'], $fakeGateway->getResponse($request->responseCode));
        }

        return $authorised
            ? redirect($params['DS_MERCHANT_URLOK'])
            : redirect($params['DS_MERCHANT_URLKO']);
    }

    public function rest(Request $request): JsonResponse
    {
        $this->ensureLocalGatewayIsEnabled();

        $params = json_decode(urldecode(base64_decode(strtr($request->get('Ds_MerchantParameters'), '-_', '+/'))), true);
        $request->responseCode = '0';

        $fakeGateway = new RedsysFakeGateway(
            $request->all(),
            config('redsys.tpv.key'),
        );

        if (isset($params['DS_MERCHANT_MERCHANTURL'])) {
            Http::post($params['DS_MERCHANT_MERCHANTURL'], $fakeGateway->getResponse($request->responseCode));
        }

        return response()->json();
    }

    /**
     * The fake gateway signs notifications with the real merchant key, so exposing it
     * outside a local setup lets anyone mark any order as paid.
     */
    private function ensureLocalGatewayIsEnabled(): void
    {
        if (config('redsys.environment') !== 'local') {
            throw LocalGatewayNotAvailable::make();
        }

        if (! app()->environment('local')) {
            throw LocalGatewayNotAvailable::make();
        }
    }
}
