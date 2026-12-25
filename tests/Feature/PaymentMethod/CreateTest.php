<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod as PaymentMethodEnum;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Facades\PaymentMethod;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

test('creates a payment method', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->paymentMethod()->files('create')));

    $paymentMethod = PaymentMethod::create(PaymentMethodData::make([
        'name' => 'Multibanco',
        'type' => PaymentMethodEnum::MB,
    ]))->execute()->get();

    expect($paymentMethod->id)->toBe(7002)
        ->and($paymentMethod->name)->toBe('Multibanco')
        ->and($paymentMethod->type)->toBe(PaymentMethodEnum::MB)
        ->and($paymentMethod->getAdditionalData())->toEqual(match ($provider) {
            Provider::VENDUS => ['change' => 0, 'type' => 'CD', 'status' => 'on', 'order' => 1, 'stores' => []],
            Provider::MOLONI => ['valid' => 1],
        });

    Http::assertSent(fn (Request $request) => match ($provider) {
        Provider::VENDUS => $request->method() === 'POST'
            && Str::contains($request->url(), 'documents/paymentmethods')
            && $request['type'] === 'CD',
        Provider::MOLONI => Str::contains($request->url(), 'paymentMethods/insert')
            && Str::contains($request->body(), 'is_mb=1'),
    });
})->with('providers');

test('fails with the provider error when the payment method is not created', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'P003', 'message' => 'Param type is required for this action. Please add it.']]], 403),
        Provider::MOLONI => mockResponse([['code' => '1 name', 'description' => "Field 'name' is required"]]),
    });

    PaymentMethod::create(PaymentMethodData::make(['name' => 'Multibanco']))->execute();
})->with('providers')->throws(RequestFailedException::class);
