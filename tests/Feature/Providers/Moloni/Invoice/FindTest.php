<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Invoice;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    mockConfiguration(Provider::MOLONI);
});

it('uses the searched type when the document type code is unknown', function (InvoiceType $type) {
    $documents = collect(fixtures()->response()->invoice()->files('find'))
        ->map(fn (array $document): array => [...$document, 'document_type' => ['saft_code' => 'XX']])
        ->all();

    Http::fake(mockResponse($documents));

    $invoices = Invoice::find(InvoiceData::make(['type' => $type]))->execute()->get();

    expect($invoices)->toHaveCount(2)
        ->and($invoices->first()->type)->toBe($type);
})->with([InvoiceType::Quote, InvoiceType::Order]);
