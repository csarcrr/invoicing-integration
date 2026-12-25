<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    mockConfiguration(Provider::MOLONI);

    $movement = fixtures()->response()->itemStock()->files('find')[0];
    $this->movementWithoutProductId = Arr::except($movement, ['product_id']);
});

it('reads the item id from the nested product when the row has no product_id', function () {
    Http::fake(mockResponse([[...$this->movementWithoutProductId, 'product' => ['product_id' => 100]]]));

    $movement = ItemStock::find()->execute()->get()->first();

    expect($movement->itemId)->toBe(100);
});

it('leaves the item id null when neither the row nor the product has a product_id', function () {
    Http::fake(mockResponse([$this->movementWithoutProductId]));

    $movement = ItemStock::find()->execute()->get()->first();

    expect($movement->itemId)->toBeNull()
        ->and($movement->id)->toBe(1)
        ->and($movement->quantity)->toBe(4);
});
