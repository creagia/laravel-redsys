<?php

namespace Creagia\LaravelRedsys\Tests;

use Creagia\LaravelRedsys\Controllers\RedsysLocalGatewayController;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\post;

const ENDPOINTS = ['index', 'post'];

function localGatewayFields(): array
{
    return [
        'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
        'Ds_Signature' => 'forged',
        'responseCode' => '0000',
        'Ds_MerchantParameters' => base64_encode(json_encode([
            'DS_MERCHANT_AMOUNT' => '1',
            'DS_MERCHANT_ORDER' => '000000000001',
            'DS_MERCHANT_MERCHANTURL' => 'https://attacker.example/notification',
            'DS_MERCHANT_URLOK' => 'https://attacker.example',
            'DS_MERCHANT_URLKO' => 'https://attacker.example',
        ])),
    ];
}

dataset('nonLocalSetups', function () {
    $setups = [
        'production app, local redsys' => ['local', 'production'],
        'staging app, local redsys' => ['local', 'staging'],
        'local app, production redsys' => ['production', 'local'],
        'local app, test redsys' => ['test', 'local'],
    ];

    foreach (ENDPOINTS as $endpoint) {
        foreach ($setups as $label => [$redsysEnvironment, $appEnvironment]) {
            yield "{$endpoint}, {$label}" => [$endpoint, $redsysEnvironment, $appEnvironment];
        }
    }
});

it('can load local gateway', function ($testModel, $redsysPayment, $redsysRequest) {
    Config::set('redsys.environment', 'local');
    App::detectEnvironment(fn () => 'local');

    post(action([RedsysLocalGatewayController::class, 'index']), $redsysRequest->getRequestFieldsArray())->assertStatus(200);
})->with('payment');

it('is not available outside a fully local setup', function (string $endpoint, string $redsysEnvironment, string $appEnvironment) {
    Http::fake();

    Config::set('redsys.environment', $redsysEnvironment);
    App::detectEnvironment(fn () => $appEnvironment);

    post(action([RedsysLocalGatewayController::class, $endpoint]), localGatewayFields())->assertNotFound();

    Http::assertNothingSent();
})->with('nonLocalSetups');

