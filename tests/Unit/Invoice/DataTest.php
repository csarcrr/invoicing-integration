<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\SettledDocumentData;
use Illuminate\Support\Collection;

it('has no type by default', function () {
    expect(InvoiceData::make([])->type)->toBeNull();
});

it('keeps document discounts, date and settled documents', function () {
    $invoice = InvoiceData::make([
        'percentageDiscount' => 2.5,
        'amountDiscount' => 100,
        'date' => '2026-10-22',
        'settledDocuments' => [SettledDocumentData::make(['documentId' => 'FT 1'])],
    ]);

    expect($invoice->percentageDiscount)->toBe(2.5)
        ->and($invoice->amountDiscount)->toBe(100)
        ->and($invoice->date?->toDateString())->toBe('2026-10-22')
        ->and($invoice->settledDocuments)->toBeInstanceOf(Collection::class)
        ->and($invoice->settledDocuments?->first()->documentId)->toBe('FT 1');
});
