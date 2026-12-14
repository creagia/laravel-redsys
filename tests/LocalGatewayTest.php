<?php

namespace Creagia\LaravelRedsys\Tests;

use Creagia\LaravelRedsys\Controllers\RedsysLocalGatewayController;
use Creagia\LaravelRedsys\RedsysRequestStatus;
use Creagia\LaravelRedsys\RequestBuilder;
use Creagia\LaravelRedsys\Tests\Models\TestModel;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;

use function Pest\Laravel\post;

const ENDPOINTS = ['index', 'post', 'rest'];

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

it('can load local gateway', function (TestModel $testModel, RequestBuilder $redsysRequestBuilder) {
    Config::set('redsys.environment', 'local');
    App::detectEnvironment(fn () => 'local');

    post(action([RedsysLocalGatewayController::class, 'index']), $redsysRequestBuilder->getRequest()->getRequestFieldsArray())->assertStatus(200);
})->with('payment');

it('is not available outside a fully local setup', function (string $endpoint, string $redsysEnvironment, string $appEnvironment) {
    $testModel = TestModel::create();
    $redsysRequestBuilder = $testModel->createRedsysRequest();
    $redsysRequestBuilder->redirect();

    Config::set('redsys.environment', $redsysEnvironment);
    App::detectEnvironment(fn () => $appEnvironment);

    post(
        action([RedsysLocalGatewayController::class, $endpoint]),
        $redsysRequestBuilder->getRequest()->getRequestFieldsArray() + ['responseCode' => '0000'],
    )->assertNotFound();

    expect($redsysRequestBuilder->request->refresh()->status)->toBe(RedsysRequestStatus::Pending->value);
    expect($testModel->refresh()->status)->not->toBe('paid');
})->with('nonLocalSetups');

it('authorises a payment through the local gateway', function (TestModel $testModel, RequestBuilder $redsysRequestBuilder) {
    Config::set('redsys.environment', 'local');
    App::detectEnvironment(fn () => 'local');

    $redsysRequestBuilder->redirect();

    post(
        action([RedsysLocalGatewayController::class, 'post']),
        $redsysRequestBuilder->getRequest()->getRequestFieldsArray() + ['responseCode' => '0000'],
    )->assertRedirect();

    expect($redsysRequestBuilder->request->refresh()->status)->toBe(RedsysRequestStatus::Success->value);
    expect($testModel->refresh()->status)->toBe('paid');
})->with('payment');

it('authorises a REST payment through the local gateway', function (TestModel $testModel, RequestBuilder $redsysRequestBuilder) {
    Config::set('redsys.environment', 'local');
    App::detectEnvironment(fn () => 'local');

    $redsysRequestBuilder->redirect();

    post(
        action([RedsysLocalGatewayController::class, 'rest']),
        $redsysRequestBuilder->getRequest()->getRequestFieldsArray(),
    )->assertOk();

    expect($redsysRequestBuilder->request->refresh()->status)->toBe(RedsysRequestStatus::Success->value);
    expect($testModel->refresh()->status)->toBe('paid');
})->with('payment');
