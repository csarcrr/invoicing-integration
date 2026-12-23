<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Moloni\CouldNotGetTaxIdException;
use CsarCrr\InvoicingIntegration\Facades\Item;

it('sends the price and the tax of a taxed item', function (Provider $provider) {
    $payload = Item::create(ItemData::make([
        'name' => 'Item Title',
        'category' => CategoryData::make(['id' => 1]),
        'price' => 2460,
        'tax' => ItemTax::NORMAL,
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('prices')['gross'])->toBe(24.6)
            ->and($payload->get('tax'))->toBe(['id' => 'NOR']),
        Provider::MOLONI => expect($payload->get('price'))->toBe(20.0)
            ->and($payload->get('taxes'))->toBe([[
                'tax_id' => 1,
                'value' => 23.0,
                'order' => 0,
                'cumulative' => 0,
            ]])
            ->and($payload->has('exemption_reason'))->toBeFalse(),
    };
})->with('providers');

it('sends the price of an exempt item', function (Provider $provider) {
    $payload = Item::create(ItemData::make([
        'category' => CategoryData::make(['id' => 1]),
        'price' => 2000,
        'tax' => ItemTax::EXEMPT,
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('prices')['gross'])->toBe(20)
            ->and($payload->get('tax')['id'])->toBe('ISE'),
        Provider::MOLONI => expect($payload->get('price'))->toBe(20.0)
            ->and($payload->get('taxes'))->toBe([[
                'tax_id' => 5,
                'value' => 0.0,
                'order' => 0,
                'cumulative' => 0,
            ]]),
    };
})->with('providers');

it('fails when the moloni tax is not configured', function (ItemTax $tax) {
    mockConfiguration(Provider::MOLONI);

    config()->set('invoicing-integration.providers.'.Provider::MOLONI->value.'.taxes', []);

    Item::create(ItemData::make([
        'category' => CategoryData::make(['id' => 1]),
        'tax' => $tax,
    ]))->getPayload();
})->with([ItemTax::NORMAL, ItemTax::EXEMPT])->throws(CouldNotGetTaxIdException::class);

it('sends the tax order from the additional data', function (Provider $provider) {
    $payload = Item::create(
        ItemData::make([
            'category' => CategoryData::make(['id' => 1]),
            'tax' => ItemTax::NORMAL,
        ])->additional(['order' => 2])
    )->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('taxes'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('taxes')[0]['order'])->toBe(2),
    };
})->with('providers');

it('sends the tax cumulative from the additional data', function (Provider $provider) {
    $payload = Item::create(
        ItemData::make([
            'category' => CategoryData::make(['id' => 1]),
            'tax' => ItemTax::NORMAL,
        ])->additional(['cumulative' => 1])
    )->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('taxes'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('taxes')[0]['cumulative'])->toBe(1),
    };
})->with('providers');
