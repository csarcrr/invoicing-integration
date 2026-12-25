<?php

declare(strict_types=1);

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

it('does not send a document type when no type is set', function (Provider $provider) {
    $find = Invoice::find();

    match ($provider) {
        Provider::VENDUS => expect($find->getPayload()->toArray())->not->toHaveKey('type'),
        Provider::MOLONI => expect($find->getUrl())->toBe('documents/getAll'),
    };
})->with('providers');

it('sends the document type of the filter', function (Provider $provider, InvoiceType $type) {
    $find = Invoice::find(InvoiceData::from(['type' => $type]));

    match ($provider) {
        Provider::VENDUS => expect($find->getPayload()->get('type'))->toBe($type->value),
        Provider::MOLONI => expect($find->getUrl())->toBe(match ($type) {
            InvoiceType::Invoice => 'invoices/getAll',
            InvoiceType::InvoiceReceipt => 'invoiceReceipts/getAll',
            InvoiceType::InvoiceSimple => 'simplifiedInvoices/getAll',
            InvoiceType::Receipt => 'receipts/getAll',
            InvoiceType::Transport => 'billsOfLading/getAll',
            InvoiceType::CreditNote => 'creditNotes/getAll',
            InvoiceType::Quote => 'estimates/getAll',
            InvoiceType::Order => 'purchaseOrder/getAll',
            InvoiceType::DeliveryNote => 'deliveryNotes/getAll',
            InvoiceType::OwnAssetsMovementGuide => 'ownAssetsMovementGuides/getAll',
        }),
    };
})->with('providers', InvoiceType::cases());

it('sends the client id of the filter', function (Provider $provider) {
    $find = Invoice::find(InvoiceData::from(['client' => ['id' => '12001']]));

    match ($provider) {
        Provider::VENDUS => expect($find->getPayload()->get('client_id'))->toBe('12001'),
        Provider::MOLONI => expect($find->getPayload()->get('customer_id'))->toBe(12001),
    };
})->with('providers');

it('does not send a client filter when no client is set', function (Provider $provider) {
    $find = Invoice::find();

    match ($provider) {
        Provider::VENDUS => expect($find->getPayload()->toArray())->not->toHaveKey('client_id'),
        Provider::MOLONI => expect($find->getPayload()->toArray())->not->toHaveKey('customer_id'),
    };
})->with('providers');

it('sends the requested page', function (Provider $provider) {
    $find = Invoice::find()->page(2);

    match ($provider) {
        Provider::VENDUS => expect($find->getPayload()->get('page'))->toBe(2),
        Provider::MOLONI => expect($find->getPayload()->get('offset'))->toBe(20),
    };
})->with('providers');

it('sends the date of the filter', function (Provider $provider) {
    $payload = Invoice::find(InvoiceData::make(['date' => Carbon::create(2026, 10, 22)]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('since'))->toBe('2026-10-22')
            ->and($payload->get('until'))->toBe('2026-10-22'),
        Provider::MOLONI => expect($payload->get('date'))->toBe('2026-10-22'),
    };
})->with('providers');

it('does not send a date filter when no date is set', function () {
    $payload = Invoice::find()->getPayload();

    expect($payload->keys()->intersect(['since', 'until', 'date']))->toBeEmpty();
})->with('providers');

it('sends the reference and the document series of the filter', function (Provider $provider) {
    $payload = Invoice::find(InvoiceData::make(['reference' => 'ORDER-1', 'documentSeriesId' => 8003]))->getPayload();

    expect($payload->toArray())->toMatchArray(match ($provider) {
        Provider::VENDUS => ['external_reference' => 'ORDER-1', 'register_id' => 8003],
        Provider::MOLONI => ['your_reference' => 'ORDER-1', 'document_set_id' => 8003],
    });
})->with('providers');

it('does not send a reference or a document series filter when none is set', function () {
    $payload = Invoice::find()->getPayload();

    expect($payload->keys()->intersect(['external_reference', 'your_reference', 'register_id', 'document_set_id']))->toBeEmpty();
})->with('providers');
