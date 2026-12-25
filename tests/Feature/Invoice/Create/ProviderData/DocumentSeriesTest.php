<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

it('sends the document series without looking up the default one', function (Provider $provider) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Invoice,
        'items' => [ItemData::from(['reference' => 'reference-1'])],
        'documentSeriesId' => 8003,
    ]))->getPayload();

    expect($payload->get(match ($provider) {
        Provider::VENDUS => 'register_id',
        Provider::MOLONI => 'document_set_id',
    }))->toBe(8003);

    Http::assertNotSent(fn (Request $request) => Str::contains($request->url(), 'documentSets/getAll'));
})->with('providers');

it('leaves the document series to the default when none is set', function (Provider $provider) {
    $payload = Invoice::create(InvoiceData::make([
        'type' => InvoiceType::Invoice,
        'items' => [ItemData::from(['reference' => 'reference-1'])],
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('register_id'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('document_set_id'))->toBe(8002),
    };
})->with('providers');
