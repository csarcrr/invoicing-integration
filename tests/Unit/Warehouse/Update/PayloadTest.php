<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;

it('builds the warehouse update request', function (Provider $provider) {
    $operation = Warehouse::update(WarehouseData::make([
        'id' => 3, 'name' => 'Warehouse', 'address' => 'Rua Um', 'city' => 'Porto',
        'postalCode' => '4000-001', 'phone' => '912345678', 'email' => 'warehouse@example.com',
    ]));

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'stores/3',
        Provider::MOLONI => 'warehouses/update',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['title' => 'Warehouse', 'address' => 'Rua Um', 'local' => 'Porto', 'postalcode' => '4000-001', 'phone' => '912345678', 'email' => 'warehouse@example.com'],
        Provider::MOLONI => ['warehouse_id' => 3, 'title' => 'Warehouse', 'address' => 'Rua Um', 'city' => 'Porto', 'zip_code' => '4000-001', 'phone' => '912345678', 'contact_email' => 'warehouse@example.com'],
    });
})->with('providers');
