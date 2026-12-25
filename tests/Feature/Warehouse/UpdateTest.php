<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;
use Illuminate\Support\Facades\Http;

test('maps the updated warehouse including contact fields', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->warehouse()->files('update')));

    $warehouse = Warehouse::update(WarehouseData::make([
        'id' => 1,
        'name' => 'Main Warehouse',
        'phone' => '220000000',
        'email' => 'warehouse@acme.test',
    ]))->execute()->get();

    expect($warehouse->id)->toBe(1)
        ->and($warehouse->name)->toBe('Main Warehouse')
        ->and($warehouse->phone)->toBe('220000000')
        ->and($warehouse->email)->toBe('warehouse@acme.test');
})->with('providers');
