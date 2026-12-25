<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Facades\Category;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;
use CsarCrr\InvoicingIntegration\Facades\Supplier;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => mockConfiguration(Provider::MOLONI));

it('throws when Moloni rejects a new write operation', function (callable $operation) {
    Http::fake(mockResponse(['valid' => 0, 'message' => 'Invalid data']));

    $operation();
})->with([
    fn () => Supplier::create(SupplierData::make(['name' => 'Supplier']))->execute(),
    fn () => Supplier::update(SupplierData::make(['id' => 1, 'name' => 'Supplier']))->execute(),
    fn () => PriceGroup::create(PriceGroupData::make(['name' => 'Retail']))->execute(),
    fn () => ItemStock::move(StockMovementData::make(['itemId' => 1, 'quantity' => 1]))->execute(),
    fn () => ItemStock::transfer(StockMovementData::make(['itemId' => 1, 'quantity' => 1, 'warehouseId' => 1, 'destinationWarehouseId' => 2]))->execute(),
    fn () => Warehouse::update(WarehouseData::make(['id' => 1, 'name' => 'Warehouse']))->execute(),
    fn () => Category::delete(CategoryData::make(['id' => 1]))->execute(),
])->throws(RequestFailedException::class);

it('includes the reply when Moloni refuses a stock movement without a message', function () {
    Http::fake(mockResponse(['status' => 'refused']));

    ItemStock::move(StockMovementData::make(['itemId' => 1, 'quantity' => 1]))->execute();
})->throws(RequestFailedException::class, '{"status":"refused"}');
