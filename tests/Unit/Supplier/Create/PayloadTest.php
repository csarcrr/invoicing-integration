<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

it('transforms supplier creation data to provider payload', function (Provider $provider) {
    $supplier = SupplierData::make([
        'name' => 'Fornecedor', 'vat' => '123456789', 'email' => 'supplier@example.com',
        'phone' => '912345678', 'website' => 'https://supplier.example.com', 'address' => 'Rua Um',
        'city' => 'Porto', 'postalCode' => '4000-001',
    ])->additional(['mobile' => '913456789', 'number' => 'SUP-1', 'fax' => '222333444']);

    $payload = Supplier::create($supplier)->getPayload()->toArray();

    expect($payload)->toBe(match ($provider) {
        Provider::VENDUS => ['fiscal_id' => '123456789', 'name' => 'Fornecedor', 'address' => 'Rua Um', 'city' => 'Porto', 'postalcode' => '4000-001', 'email' => 'supplier@example.com', 'phone' => '912345678', 'website' => 'https://supplier.example.com', 'mobile' => '913456789'],
        Provider::MOLONI => ['number' => 'SUP-1', 'fax' => '222333444', 'vat' => '123456789', 'name' => 'Fornecedor', 'email' => 'supplier@example.com', 'phone' => '912345678', 'website' => 'https://supplier.example.com', 'address' => 'Rua Um', 'city' => 'Porto', 'zip_code' => '4000-001'],
    });
})->with('providers');
