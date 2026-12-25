<?php

declare(strict_types=1);

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;

it('builds the stock transfer request', function (Provider $provider) {
    $operation = ItemStock::transfer(StockMovementData::make([
        'itemId' => 10, 'quantity' => 4, 'warehouseId' => 1, 'destinationWarehouseId' => 2,
        'date' => Carbon::create(2026, 10, 22, 10), 'notes' => 'Transfer',
    ]));

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'products/stocks',
        Provider::MOLONI => 'productStocks/moveToWarehouse',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['product_id' => 10, 'type' => 'transfer', 'amount' => 4, 'store_id' => 1, 'obs' => '2026-10-22 10:00:00 - Transfer', 'store_id_target' => 2],
        Provider::MOLONI => ['product_id' => 10, 'qty' => 4, 'movement_date' => '2026-10-22 10:00:00', 'from_warehouse_id' => 1, 'to_warehouse_id' => 2, 'notes' => 'Transfer'],
    });
})->with('providers');
