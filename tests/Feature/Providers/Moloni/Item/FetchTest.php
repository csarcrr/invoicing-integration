<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Item;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    mockConfiguration(Provider::MOLONI);
});

it('keeps an unmapped product category in the additional data', function () {
    Http::fake(mockResponse([...fixtures()->response()->item()->files('fetch'), 'at_product_category' => 'B']));

    $item = Item::fetch(ItemData::make(['id' => 1542]))->execute()->get();

    expect($item->stockCategory)->toBeNull()
        ->and($item->getAdditionalData())->toHaveKey('at_product_category', 'B');
});
