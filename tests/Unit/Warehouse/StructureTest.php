<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldCreateWarehouse;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldUpdateWarehouse;
use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;

it('is an instance of the correct when creating a warehouse', function (Provider $provider) {
    expect(Warehouse::create(WarehouseData::make(['name' => 'Loja'])))->toBeInstanceOf(ShouldCreateWarehouse::class);
})->with('providers');

it('is an instance of the correct when updating a warehouse', function (Provider $provider) {
    expect(Warehouse::update(WarehouseData::make(['id' => 1])))->toBeInstanceOf(ShouldUpdateWarehouse::class);
})->with('providers');
