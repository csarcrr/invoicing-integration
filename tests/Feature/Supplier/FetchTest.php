<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;
use Illuminate\Support\Facades\Http;

test('maps the provider response onto SupplierData', function () {
    Http::fake(mockResponse(fixtures()->response()->supplier()->files('fetch')));

    $supplier = Supplier::fetch(SupplierData::make(['id' => 1234]))->execute()->get();

    expect($supplier->id)->toBe(1234)
        ->and($supplier->name)->toBe('Acme Supplies')
        ->and($supplier->vat)->toBe('508000000')
        ->and($supplier->email)->toBe('orders@acme.test')
        ->and($supplier->phone)->toBe('220000000')
        ->and($supplier->website)->toBe('https://acme.test')
        ->and($supplier->address)->toBe('Rua das Flores, 10')
        ->and($supplier->city)->toBe('Porto')
        ->and($supplier->postalCode)->toBe('4000-100')
        ->and($supplier->country)->toBe('PT');
})->with('providers');

test('keeps the unmapped response fields as additional data', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->supplier()->files('fetch')));

    $supplier = Supplier::fetch(SupplierData::make(['id' => 1234]))->execute()->get();

    match ($provider) {
        Provider::VENDUS => expect($supplier->getAdditionalData())->toBe(['mobile' => '910000000']),
        Provider::MOLONI => expect($supplier->getAdditionalData())->toHaveKey('number', 'F001'),
    };
})->with('providers');
