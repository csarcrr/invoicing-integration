<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Facades\ItemStock;
use Illuminate\Support\Facades\Http;

test('maps each stock movement onto StockMovementData', function () {
    Http::fake(mockResponse(fixtures()->response()->itemStock()->files('find')));

    $movements = ItemStock::find()->execute()->get();

    expect($movements)->toHaveCount(2)
        ->and($movements->first()->quantity)->toBe(4)
        ->and($movements->first()->notes)->toBe('Restock')
        ->and($movements->first()->date?->toDateTimeString())->toBe('2026-11-10 10:15:32');
})->with('providers');

test('keeps a zero quantity in the additional data', function () {
    Http::fake(mockResponse(fixtures()->response()->itemStock()->files('find')));

    $movement = ItemStock::find()->execute()->get()->last();

    expect($movement->quantity)->toBeNull()
        ->and($movement->getAdditionalData()['qty'])->toBe(0);
})->with('providers');
