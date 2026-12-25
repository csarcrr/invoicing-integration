<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\MultibancoReferenceData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\MultibancoGateway;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

it('asks the provider to generate a multibanco reference', function (Provider $provider, ?InvoiceType $type, MultibancoGateway $gateway) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => $type,
        'items' => [ItemData::from(['reference' => 'reference-1', 'price' => 1000])],
        'multibancoReference' => MultibancoReferenceData::make(['gateway' => $gateway]),
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get($gateway->value))->toBe('yes')
            ->and($payload->has('multibanco'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('generate_mb_reference'))->toBe(1),
    };
})->with('providers')->with([
    InvoiceType::Invoice,
    InvoiceType::InvoiceReceipt,
    InvoiceType::InvoiceSimple,
    null,
])->with(MultibancoGateway::cases());

it('sends your own multibanco reference', function (Provider $provider) {
    if ($provider === Provider::MOLONI) {
        $this->markTestSkipped('Moloni only generates references.');
    }

    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Invoice,
        'items' => [ItemData::from(['reference' => 'reference-1', 'price' => 2253])],
        'multibancoReference' => MultibancoReferenceData::make([
            'entity' => '10022',
            'reference' => '222333444',
            'amount' => 2253,
        ]),
    ]))->getPayload();

    expect($payload->get('multibanco'))->toBe([
        'entity' => '10022',
        'reference' => '222333444',
        'amount' => 22.53,
    ]);
})->with('providers');

it('does not ask for a multibanco reference when none is set', function () {
    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Invoice,
        'items' => [ItemData::from(['reference' => 'reference-1', 'price' => 1000])],
    ]))->getPayload();

    expect($payload->keys()->intersect(['ifthenpay', 'eupago', 'multibanco', 'generate_mb_reference']))->toBeEmpty();
})->with('providers');
