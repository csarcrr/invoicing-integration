<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

it('sends the document reference', function (Provider $provider) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Invoice,
        'items' => [ItemData::from(['reference' => 'reference-1'])],
        'reference' => 'ORDER-1',
    ]))->getPayload();

    expect($payload->get(match ($provider) {
        Provider::VENDUS => 'external_reference',
        Provider::MOLONI => 'your_reference',
    }))->toBe('ORDER-1');
})->with('providers');

it('does not send a document reference when none is set', function () {
    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Invoice,
        'items' => [ItemData::from(['reference' => 'reference-1'])],
    ]))->getPayload();

    expect($payload->keys()->intersect(['external_reference', 'your_reference']))->toBeEmpty();
})->with('providers');
