<?php

declare(strict_types=1);

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Data\RelatedDocumentReferenceData;
use CsarCrr\InvoicingIntegration\Data\SettledDocumentData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

beforeEach(function () {
    Carbon::setTestNow('2025-06-15');
});

it('transforms to provider payload with related document', function (Provider $provider, string $fixtureName, InvoiceType $type) {
    fakeProviderPaymentMethods($provider);

    $data = fixtures()->request()->invoice()->relatedDocument()->files($fixtureName);

    $invoice = Invoice::create(InvoiceData::make([
        'type' => $type,
        'items' => [ItemData::from(['reference' => 'reference-1'])],
        'payments' => [PaymentData::from(['amount' => 1000, 'method' => PaymentMethod::CREDIT_CARD])],
        'relatedDocument' => match ($provider) {
            Provider::VENDUS => 'FT 01P2025/1',
            Provider::MOLONI => '99999999',
        },
    ]));

    expect($invoice->getPayload())->toMatchArray($data)
        ->not->toHaveKey('related_document_id');
})->with('providers')->with([
    ['rg_related_document', InvoiceType::Receipt],
]);

it('transforms to provider payload with related document on invoice types', function (Provider $provider, string $fixtureName, InvoiceType $type) {
    fakeProviderPaymentMethods($provider);

    $data = fixtures()->request()->invoice()->relatedDocument()->files($fixtureName);

    $invoice = Invoice::create(InvoiceData::make([
        'type' => $type,
        'items' => [ItemData::from(['reference' => 'reference-1'])],
        'payments' => [PaymentData::from(['amount' => 1000, 'method' => PaymentMethod::CREDIT_CARD])],
        'relatedDocument' => '99999999',
    ]));

    $payload = $invoice->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload)->toMatchArray($data),
        Provider::MOLONI => expect($payload)->not->toHaveKey('associated_documents'),
    };
})->with('providers')->with([
    ['normal_related_document', InvoiceType::Invoice],
    ['normal_related_document', InvoiceType::InvoiceReceipt],
    ['normal_related_document', InvoiceType::InvoiceSimple],
]);

it('transforms to provider payload with credit note related document', function (Provider $provider, string $fixtureName) {
    fakeProviderPaymentMethods($provider);

    $data = fixtures()->request()->invoice()->relatedDocument()->files($fixtureName);

    $invoice = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::CreditNote,
        'items' => [ItemData::from(['reference' => 'reference-1', 'relatedDocument' => RelatedDocumentReferenceData::from(['documentId' => 'FT 01P2025/1', 'row' => 1])])],
        'payments' => [PaymentData::from(['amount' => 1000, 'method' => PaymentMethod::CREDIT_CARD])],
        'relatedDocument' => 'FT 01P2025/1',
        'creditNoteReason' => 'Product damaged',
    ]));

    expect($invoice->getPayload())->toMatchArray($data);
})->with('providers', ['nc_related_document']);

it('sends the settled documents of a receipt', function (Provider $provider) {
    fakeProviderPaymentMethods($provider);

    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Receipt,
        'payments' => [PaymentData::from(['amount' => 1000, 'method' => PaymentMethod::CREDIT_CARD])],
        'settledDocuments' => [
            SettledDocumentData::make(['documentId' => '98765'])->additional(['value' => 4.5]),
            SettledDocumentData::make(['documentId' => '98766'])->additional(['value' => 5.5]),
        ],
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('invoices'))->toBe([
            ['document_number' => '98765'],
            ['document_number' => '98766'],
        ]),
        Provider::MOLONI => expect($payload->get('associated_documents'))->toBe([
            ['associated_id' => 98765, 'value' => 4.5],
            ['associated_id' => 98766, 'value' => 5.5],
        ]),
    };
})->with('providers');

it('sends the related document together with the settled documents', function (Provider $provider) {
    fakeProviderPaymentMethods($provider);

    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Receipt,
        'payments' => [PaymentData::from(['amount' => 1000, 'method' => PaymentMethod::CREDIT_CARD])],
        'relatedDocument' => '99999999',
        'settledDocuments' => [SettledDocumentData::make(['documentId' => '98765'])->additional(['value' => 5.5])],
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('invoices'))->toBe([
            ['document_number' => '99999999'],
            ['document_number' => '98765'],
        ]),
        Provider::MOLONI => expect($payload->get('associated_documents'))->toBe([
            ['associated_id' => 99999999, 'value' => 10.0],
            ['associated_id' => 98765, 'value' => 5.5],
        ]),
    };
})->with('providers');
