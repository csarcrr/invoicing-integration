<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\ItemStockData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\StockCategory;
use CsarCrr\InvoicingIntegration\Facades\Item;

it('sends the stock from the additional data', function (Provider $provider) {
    $payload = Item::create(
        ItemData::make(['category' => CategoryData::make(['id' => 1])])->additional(['stock' => 5])
    )->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('stock'))->toBe(['control' => '1']),
        Provider::MOLONI => expect($payload->get('stock'))->toBe(5),
    };
})->with('providers');

it('sends the stock category, the minimum stock and the opening stock', function (Provider $provider) {
    $payload = Item::create(ItemData::make([
        'category' => CategoryData::make(['id' => 1]),
        'stockCategory' => StockCategory::FinishedProduct,
        'minimumStock' => 3.5,
        'stock' => [ItemStockData::make(['warehouseId' => 1, 'quantity' => 5])],
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('stock'))->toBe([
            'control' => '1',
            'type' => 'A',
            'stores' => [['id' => 1, 'stock' => 5, 'stock_alert' => 3.5]],
        ]),
        Provider::MOLONI => expect($payload->get('at_product_category'))->toBe('A')
            ->and($payload->get('minimum_stock'))->toBe(3.5)
            ->and($payload->get('warehouses'))->toBe([['warehouse_id' => 1, 'stock' => 5]]),
    };
})->with('providers');
