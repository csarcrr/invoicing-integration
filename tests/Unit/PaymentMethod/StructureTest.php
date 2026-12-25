<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PaymentMethod\ShouldCreatePaymentMethod;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PaymentMethod\ShouldFindPaymentMethod;
use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\PaymentMethod;

it('is an instance of the correct when creating a payment method', function () {
    expect(PaymentMethod::create(PaymentMethodData::make(['name' => 'Multibanco'])))->toBeInstanceOf(ShouldCreatePaymentMethod::class);
})->with('providers');

it('is an instance of the correct when finding payment methods', function (Provider $provider) {
    expect(PaymentMethod::find())->toBeInstanceOf(ShouldFindPaymentMethod::class);
})->with('providers');
