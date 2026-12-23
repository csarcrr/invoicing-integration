<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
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
