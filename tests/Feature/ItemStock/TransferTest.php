<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;
use Illuminate\Support\Facades\Http;

test('transfers stock between warehouses', function () {
    Http::fake(mockResponse(fixtures()->response()->itemStock()->files('transfer')));

    $movement = ItemStock::transfer(StockMovementData::make([
        'itemId' => 10,
        'quantity' => 4,
        'warehouseId' => 1,
        'destinationWarehouseId' => 2,
    ]))->execute()->get();

    expect($movement->itemId)->toBe(10)
        ->and($movement->quantity)->toBe(4)
        ->and($movement->warehouseId)->toBe(1)
        ->and($movement->destinationWarehouseId)->toBe(2);

    Http::assertSentCount(1);
})->with('providers');
