<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Facades\Supplier;
use Illuminate\Support\Facades\Http;

test('returns the updated supplier', function () {
    Http::fake(mockResponse(fixtures()->response()->supplier()->files('update')));

    $supplier = Supplier::update(SupplierData::make(['id' => 1234, 'name' => 'Acme Supplies']))->execute()->get();

    expect($supplier->id)->toBe(1234)
        ->and($supplier->name)->toBe('Acme Supplies');
})->with('providers');
