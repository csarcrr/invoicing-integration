<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

it('builds the supplier update request', function (Provider $provider) {
    $operation = Supplier::update(SupplierData::make(['id' => 42, 'name' => 'Fornecedor', 'phone' => '912345678']));

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'suppliers/42',
        Provider::MOLONI => 'suppliers/update',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['name' => 'Fornecedor', 'phone' => '912345678'],
        Provider::MOLONI => ['supplier_id' => 42, 'name' => 'Fornecedor', 'phone' => '912345678'],
    });
})->with('providers');
