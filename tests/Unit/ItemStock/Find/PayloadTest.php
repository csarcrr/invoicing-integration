<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;

it('filters item stock find requests by warehouse and page only', function (Provider $provider) {
    $operation = ItemStock::find(StockMovementData::make(['itemId' => 10, 'warehouseId' => 2]))->page(2);

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'products/stockmovements',
        Provider::MOLONI => 'productStocks/getAll',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['page' => 2, 'store_id' => 2],
        Provider::MOLONI => ['warehouse_id' => 2, 'qty' => 20, 'offset' => 20],
    });
})->with('providers');
