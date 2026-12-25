<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\ItemSupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Item;

it('sends the item supplier and cost', function (Provider $provider) {
    $payload = Item::create(ItemData::make([
        'category' => CategoryData::make(['id' => 1]),
        'price' => 2000,
        'suppliers' => [ItemSupplierData::make(['supplierId' => 7, 'cost' => 950, 'reference' => 11])],
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('supplier_code'))->toBe(11)
            ->and($payload->get('prices'))->toEqual(['gross' => 20, 'supply' => 9.5]),
        Provider::MOLONI => expect($payload->get('suppliers'))->toBe([
            ['supplier_id' => 7, 'cost_price' => 9.5, 'reference' => 11],
        ]),
    };
})->with('providers');

it('does not send a supplier when the item has none', function (Provider $provider) {
    $payload = Item::create(ItemData::make([
        'category' => CategoryData::make(['id' => 1]),
        'price' => 2000,
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('supplier_code'))->toBeFalse()
            ->and($payload->get('prices'))->not->toHaveKey('supply'),
        Provider::MOLONI => expect($payload->has('suppliers'))->toBeFalse(),
    };
})->with('providers');
