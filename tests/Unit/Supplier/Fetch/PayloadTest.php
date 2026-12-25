<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

it('builds the supplier fetch request', function (Provider $provider) {
    $operation = Supplier::fetch(SupplierData::make(['id' => 42]));

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'suppliers/42',
        Provider::MOLONI => 'suppliers/getOne',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => [],
        Provider::MOLONI => ['supplier_id' => 42],
    });
})->with('providers');
