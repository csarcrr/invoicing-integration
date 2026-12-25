<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\RelatedDocumentReferenceData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

it('sends the document percentage discount', function (Provider $provider, ?InvoiceType $type) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => $type,
        'items' => [ItemData::from(['reference' => 'reference-1', 'price' => 1000])],
        'percentageDiscount' => 2.5,
    ]))->getPayload();

    expect($payload->get(match ($provider) {
        Provider::VENDUS => 'discount_percentage',
        Provider::MOLONI => 'financial_discount',
    }))->toBe(2.5);
})->with('providers')->with([
    InvoiceType::Invoice,
    InvoiceType::InvoiceReceipt,
    InvoiceType::InvoiceSimple,
    InvoiceType::Quote,
    InvoiceType::Order,
    null,
]);

it('sends the document amount discount', function (Provider $provider, ?InvoiceType $type) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => $type,
        'items' => [ItemData::from(['reference' => 'reference-1', 'price' => 1000])],
        'amountDiscount' => 150,
    ]))->getPayload();

    expect($payload->get(match ($provider) {
        Provider::VENDUS => 'discount_amount',
        Provider::MOLONI => 'special_discount',
    }))->toBe(1.5);
})->with('providers')->with([
    InvoiceType::Invoice,
    InvoiceType::InvoiceReceipt,
    InvoiceType::InvoiceSimple,
    InvoiceType::Order,
    null,
]);

it('sends the percentage discount of a credit note', function (Provider $provider) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::CreditNote,
        'items' => [ItemData::from([
            'reference' => 'reference-1',
            'price' => 1000,
            'relatedDocument' => RelatedDocumentReferenceData::from(['documentId' => '98765', 'row' => 1]),
        ])],
        'percentageDiscount' => 50,
        'creditNoteReason' => 'Broken product',
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('discount_percentage'))->toBe(50),
        Provider::MOLONI => expect($payload->get('financial_discount'))->toBe(50)
            ->and($payload->get('associated_documents'))->toBe([['associated_id' => 98765, 'value' => 5.0]]),
    };
})->with('providers');

it('does not send document discounts when none is set', function (Provider $provider) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Invoice,
        'items' => [ItemData::from(['reference' => 'reference-1', 'price' => 1000])],
    ]))->getPayload();

    expect($payload)->not->toHaveKeys(match ($provider) {
        Provider::VENDUS => ['discount_percentage', 'discount_amount'],
        Provider::MOLONI => ['financial_discount', 'special_discount'],
    });
})->with('providers');
