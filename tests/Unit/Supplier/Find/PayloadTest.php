<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

it('transforms supplier find filters and search to provider payload', function (Provider $provider) {
    $operation = Supplier::find(SupplierData::make(['vat' => '123456789', 'name' => 'Fornecedor']))
        ->search('supplier')->page(2);

    expect($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['page' => 2, 'q' => 'supplier', 'fiscal_id' => '123456789', 'name' => 'Fornecedor'],
        Provider::MOLONI => ['search' => 'supplier', 'qty' => 20, 'offset' => 20],
    });
})->with('providers');

it('prioritizes the vat filter over the name without search', function (Provider $provider) {
    $payload = Supplier::find(SupplierData::make(['vat' => '123456789', 'name' => 'Fornecedor']))->getPayload()->toArray();

    expect($payload)->toMatchArray(match ($provider) {
        Provider::VENDUS => ['fiscal_id' => '123456789', 'name' => 'Fornecedor'],
        Provider::MOLONI => ['vat' => '123456789'],
    });
})->with('providers');

it('uses fluent supplier search', function (Provider $provider) {
    $operation = Supplier::find()->search('supplier');

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'suppliers',
        Provider::MOLONI => 'suppliers/getBySearch',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['page' => 1, 'q' => 'supplier'],
        Provider::MOLONI => ['search' => 'supplier', 'qty' => 20, 'offset' => 0],
    });
})->with('providers');
