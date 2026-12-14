<?php

namespace Creagia\LaravelRedsys\Controllers;

use Creagia\LaravelRedsys\Exceptions\LocalGatewayNotAvailable;
use Creagia\Redsys\RedsysFakeGateway;
use Creagia\Redsys\RedsysResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

class RedsysLocalGatewayController
{
    public function index(Request $request): View
    {
        $this->ensureLocalGatewayIsEnabled();

        $params = $this->decodeMerchantParameters($request);

        return view('redsys::localGateway', [
            'originalPost' => $request->all(),
            'params' => $params,
        ]);
    }

    public function post(Request $request): RedirectResponse|Redirector
    {
        $this->ensureLocalGatewayIsEnabled();

        $params = $this->decodeMerchantParameters($request);

        $authorised = RedsysResponse::isAuthorisedCode((int) $request->responseCode);

        $fakeGateway = new RedsysFakeGateway(
            $request->all(),
            config('redsys.tpv.key'),
        );

        if (isset($params['DS_MERCHANT_MERCHANTURL'])) {
            // https://stackoverflow.com/questions/61703814/guzzle-cannot-send-a-web-request-to-the-same-server
            $request = Request::create(
                $params['DS_MERCHANT_MERCHANTURL'],
                'POST',
                $fakeGateway->getResponse($request->responseCode)
            );
            app()->handle($request);
        }

        return $authorised
            ? redirect($params['DS_MERCHANT_URLOK'])
            : redirect($params['DS_MERCHANT_URLKO']);
    }

    public function rest(Request $request): JsonResponse
    {
        $this->ensureLocalGatewayIsEnabled();

        $params = $this->decodeMerchantParameters($request);

        $request->responseCode = '0';

        $fakeGateway = new RedsysFakeGateway(
            $request->all(),
            config('redsys.tpv.key'),
        );

        if (isset($params['DS_MERCHANT_MERCHANTURL'])) {
            // https://stackoverflow.com/questions/61703814/guzzle-cannot-send-a-web-request-to-the-same-server
            $request = Request::create(
                $params['DS_MERCHANT_MERCHANTURL'],
                'POST',
                $fakeGateway->getResponse($request->responseCode)
            );
            app()->handle($request);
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

    /** @return array<string, mixed> */
    private function decodeMerchantParameters(Request $request): array
    {
        $encodedParameters = strtr((string) $request->input('Ds_MerchantParameters'), '-_', '+/');

        $params = json_decode(urldecode(base64_decode($encodedParameters)), true);

        return is_array($params) ? $params : [];
    }
}
