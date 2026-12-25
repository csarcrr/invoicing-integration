<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Facades\Supplier;
use Illuminate\Support\Facades\Http;

test('returns the created supplier', function () {
    Http::fake(mockResponse(fixtures()->response()->supplier()->files('create')));

    $supplier = Supplier::create(SupplierData::make(['name' => 'Acme Supplies']))->execute()->get();

    expect($supplier->id)->toBe(1234)
        ->and($supplier->name)->toBe('Acme Supplies');
})->with('providers');
