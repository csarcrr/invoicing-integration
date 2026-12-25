<?php

declare(strict_types=1);

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

it('sends the document date from the additional data', function (Provider $provider) {
    $payload = Invoice::create(
        InvoiceData::make([
            'type' => InvoiceType::Invoice,
            'items' => [ItemData::from(['reference' => 'reference-1'])],
        ])->additional(['date' => '2026-12-01'])
    )->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('date'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('date'))->toBe('2026-12-01'),
    };
})->with('providers');

it('sends the expiration date from the additional data when no due date is set', function (Provider $provider) {
    $payload = Invoice::create(
        InvoiceData::make([
            'type' => InvoiceType::Invoice,
            'items' => [ItemData::from(['reference' => 'reference-1'])],
        ])->additional(['expiration_date' => '2026-12-01'])
    )->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('expiration_date'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('expiration_date'))->toBe('2026-12-01'),
    };
})->with('providers');

it('sends the document date over the date from the additional data', function () {
    $payload = Invoice::create(
        InvoiceData::make([
            'type' => InvoiceType::Invoice,
            'items' => [ItemData::from(['reference' => 'reference-1'])],
            'date' => Carbon::create(2026, 10, 22),
        ])->additional(['date' => '2026-12-01'])
    )->getPayload();

    expect($payload->get('date'))->toBe('2026-10-22');
})->with('providers');
