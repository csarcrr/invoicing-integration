<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod as PaymentMethodEnum;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\PaymentMethod;

it('transforms payment method data to provider payload', function () {
    $payload = PaymentMethod::create(PaymentMethodData::make([
        'name' => 'Multibanco',
        'type' => PaymentMethodEnum::MB,
    ]))->getPayload()->toArray();

    expect($payload)->toEqual(fixtures()->request()->paymentMethod()->files('create'));
})->with('providers');

it('maps the payment method type to the provider kind', function (Provider $provider, ?PaymentMethodEnum $type, ?string $vendusType, array $moloniFlags) {
    $payload = PaymentMethod::create(PaymentMethodData::make(['name' => 'Método', 'type' => $type]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('type'))->toBe($vendusType),
        Provider::MOLONI => expect($payload->toArray())->toMatchArray($moloniFlags),
    };
})->with('providers')->with([
    'money' => [PaymentMethodEnum::MONEY, 'NU', ['is_numerary' => 1, 'is_mb' => 0, 'is_credit' => 0]],
    'mb' => [PaymentMethodEnum::MB, 'CD', ['is_numerary' => 0, 'is_mb' => 1, 'is_credit' => 0]],
    'credit card' => [PaymentMethodEnum::CREDIT_CARD, 'CC', ['is_numerary' => 0, 'is_mb' => 0, 'is_credit' => 1]],
    'money transfer' => [PaymentMethodEnum::MONEY_TRANSFER, 'TB', ['is_numerary' => 0, 'is_mb' => 0, 'is_credit' => 0]],
    'current account' => [PaymentMethodEnum::CURRENT_ACCOUNT, 'DNP', ['is_numerary' => 0, 'is_mb' => 0, 'is_credit' => 0]],
    'no type' => [null, null, ['is_numerary' => 0, 'is_mb' => 0, 'is_credit' => 0]],
]);

it('sends the provider-only fields from the additional data', function (Provider $provider) {
    $payload = PaymentMethod::create(
        PaymentMethodData::make(['name' => 'Cheque'])->additional(['type' => 'CH', 'change' => 0, 'status' => 'off'])
    )->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->toArray())->toBe(['title' => 'Cheque', 'type' => 'CH', 'change' => 0, 'status' => 'off']),
        Provider::MOLONI => expect($payload->toArray())->not->toHaveKeys(['type', 'change', 'status']),
    };
})->with('providers');

it('sends the payment method type over the type from the additional data', function (Provider $provider) {
    $payload = PaymentMethod::create(
        PaymentMethodData::make(['name' => 'Numerário', 'type' => PaymentMethodEnum::MONEY])->additional(['type' => 'CH'])
    )->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('type'))->toBe('NU'),
        Provider::MOLONI => expect($payload->get('is_numerary'))->toBe(1),
    };
})->with('providers');
