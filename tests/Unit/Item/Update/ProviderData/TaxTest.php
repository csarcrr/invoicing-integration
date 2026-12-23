<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Moloni\CouldNotGetTaxIdException;
use CsarCrr\InvoicingIntegration\Facades\Item;
use Illuminate\Support\Facades\Http;

it('sends a zero price', function (Provider $provider) {
    fakeItemUpdate($provider);

    $payload = Item::update(ItemData::make(['id' => 1542, 'price' => 0]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('prices')['gross'])->toBe(0),
        Provider::MOLONI => expect($payload->get('price'))->toBe(0.0),
    };
})->with('providers');

it('sends the price using the current tax', function (Provider $provider) {
    fakeItemUpdate($provider);

    $payload = Item::update(ItemData::make(['id' => 1542, 'price' => 2460]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('prices')['gross'])->toBe(24.6)
            ->and($payload->has('tax'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('price'))->toBe(20.0)
            ->and($payload->get('taxes'))->toBe([['tax_id' => 1, 'value' => 4.6, 'order' => 0, 'cumulative' => 0]]),
    };
})->with('providers');

it('keeps the gross price when only the tax changes', function (Provider $provider) {
    fakeItemUpdate($provider);

    $payload = Item::update(ItemData::make(['id' => 1542, 'tax' => ItemTax::REDUCED]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('tax')['id'])->toBe(ItemTax::REDUCED->vendus())
            ->and($payload->has('prices'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('price'))->toBe(23.2075)
            ->and($payload->get('taxes'))->toBe([['tax_id' => 3, 'value' => 6.0, 'order' => 0, 'cumulative' => 0]]),
    };
})->with('providers');

it('keeps the gross price when the tax changes to exempt', function (Provider $provider) {
    fakeItemUpdate($provider);

    $payload = Item::update(ItemData::make(['id' => 1542, 'tax' => ItemTax::EXEMPT]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('tax')['id'])->toBe('ISE'),
        Provider::MOLONI => expect($payload->get('price'))->toBe(24.6)
            ->and($payload->get('taxes'))->toBe([['tax_id' => 5, 'value' => 0.0, 'order' => 0, 'cumulative' => 0]]),
    };
})->with('providers');

it('sends the price with the new tax when both change', function (Provider $provider) {
    fakeItemUpdate($provider);

    $payload = Item::update(ItemData::make(['id' => 1542, 'price' => 1060, 'tax' => ItemTax::REDUCED]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('prices')['gross'])->toBe(10.6)
            ->and($payload->get('tax')['id'])->toBe(ItemTax::REDUCED->vendus()),
        Provider::MOLONI => expect($payload->get('price'))->toBe(10.0)
            ->and($payload->get('taxes'))->toBe([['tax_id' => 3, 'value' => 6.0, 'order' => 0, 'cumulative' => 0]]),
    };
})->with('providers');

it('sends the price without tax when both change to exempt', function () {
    mockConfiguration(Provider::MOLONI);
    fakeItemUpdate(Provider::MOLONI);

    $payload = Item::update(ItemData::make(['id' => 1542, 'price' => 1000, 'tax' => ItemTax::EXEMPT]))->getPayload();

    expect($payload->get('price'))->toBe(10.0)
        ->and($payload->get('taxes'))->toBe([['tax_id' => 5, 'value' => 0.0, 'order' => 0, 'cumulative' => 0]]);
});

it('sends the exemption reason', function (Provider $provider) {
    fakeItemUpdate($provider);

    $law = 'Artigo 13.º do CIVA';

    $payload = Item::update(ItemData::make([
        'id' => 1542,
        'tax' => ItemTax::EXEMPT,
        'taxExemptionReason' => 'M04',
        'taxExemptionLaw' => $law,
    ]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->get('tax')['exemption'])->toBe('M04')
            ->and($payload->get('tax')['exemption_law'])->toBe($law),
        Provider::MOLONI => expect($payload->get('exemption_reason'))->toBe('M04')
            ->and($payload->has('tax_exemption_law'))->toBeFalse(),
    };
})->with('providers');

it('resolves the moloni exemption reason from the tax', function (array $data, string $expected) {
    mockConfiguration(Provider::MOLONI);
    fakeItemUpdate(Provider::MOLONI, 'fetch_with_relations');

    $payload = Item::update(ItemData::make(['id' => 1542, ...$data]))->getPayload();

    expect($payload->get('exemption_reason'))->toBe($expected);
})->with([
    'tax is not exempt' => [['tax' => ItemTax::NORMAL], ''],
    'tax is exempt without reason' => [['tax' => ItemTax::EXEMPT], 'M07'],
    'no tax' => [[], 'M07'],
]);

it('fails when the moloni tax is not configured, without any request', function (ItemTax $tax) {
    mockConfiguration(Provider::MOLONI);
    fakeItemUpdate(Provider::MOLONI);
    config()->set('invoicing-integration.providers.'.Provider::MOLONI->value.'.taxes', []);

    expect(fn () => Item::update(ItemData::make(['id' => 1542, 'tax' => $tax]))->execute())
        ->toThrow(CouldNotGetTaxIdException::class);

    Http::assertNothingSent();
})->with([ItemTax::NORMAL, ItemTax::EXEMPT]);

it('sends the tax order from the additional data', function (Provider $provider) {
    fakeItemUpdate($provider);

    $payload = Item::update(ItemData::make(['id' => 1542, 'tax' => ItemTax::REDUCED])->additional(['order' => 2]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('taxes'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('taxes')[0]['order'])->toBe(2),
    };
})->with('providers');

it('sends the tax cumulative from the additional data', function (Provider $provider) {
    fakeItemUpdate($provider);

    $payload = Item::update(ItemData::make(['id' => 1542, 'tax' => ItemTax::REDUCED])->additional(['cumulative' => 1]))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('taxes'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('taxes')[0]['cumulative'])->toBe(1),
    };
})->with('providers');
