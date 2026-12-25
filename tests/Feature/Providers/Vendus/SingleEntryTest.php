<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod as PaymentMethodEnum;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Category;
use CsarCrr\InvoicingIntegration\Facades\Client;
use CsarCrr\InvoicingIntegration\Facades\DocumentType;
use CsarCrr\InvoicingIntegration\Facades\Invoice;
use CsarCrr\InvoicingIntegration\Facades\Item;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;
use CsarCrr\InvoicingIntegration\Facades\PaymentMethod;
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;
use CsarCrr\InvoicingIntegration\Facades\Salesman;
use CsarCrr\InvoicingIntegration\Facades\Supplier;
use CsarCrr\InvoicingIntegration\Facades\Tax;
use CsarCrr\InvoicingIntegration\Facades\TaxExemption;
use CsarCrr\InvoicingIntegration\Facades\Unit;
use CsarCrr\InvoicingIntegration\Facades\User;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    mockConfiguration(Provider::VENDUS);
});

test('finds one entry sent as an object like one entry sent in a list', function (string $facade, string $resource, string $fixtureName) {
    $entry = fixtures()->response()->{$resource}()->files($fixtureName)[0];

    Http::fakeSequence()
        ->push([$entry])
        ->push($entry);

    $fromList = $facade::find()->execute()->get();
    $fromObject = $facade::find()->execute()->get();

    expect($fromObject)->toHaveCount(1)
        ->and($fromObject->first()->toArray())->toEqual($fromList->first()->toArray());
})->with([
    'category' => [Category::class, 'category', 'response_multiple'],
    'client' => [Client::class, 'client', 'response_multiple'],
    'document type' => [DocumentType::class, 'documentType', 'response_multiple'],
    'invoice' => [Invoice::class, 'invoice', 'find'],
    'item' => [Item::class, 'item', 'response_multiple'],
    'item stock' => [ItemStock::class, 'itemStock', 'find'],
    'payment method' => [PaymentMethod::class, 'paymentMethod', 'response_multiple'],
    'price group' => [PriceGroup::class, 'priceGroup', 'find'],
    'salesman' => [Salesman::class, 'salesman', 'find'],
    'supplier' => [Supplier::class, 'supplier', 'find'],
    'tax' => [Tax::class, 'tax', 'response_multiple'],
    'tax exemption' => [TaxExemption::class, 'taxExemption', 'response_multiple'],
    'unit' => [Unit::class, 'unit', 'response_multiple'],
    'user' => [User::class, 'user', 'find'],
    'warehouse' => [Warehouse::class, 'warehouse', 'response_multiple'],
]);

test('finds an item whose only store stock is sent as an object', function () {
    $response = fixtures()->response()->item()->files('fetch');
    $response['stock']['stores'] = ['store_id' => 1, 'stock' => 40, 'alert' => 0];

    Http::fake(mockResponse([$response]));

    $item = Item::find()->execute()->get()->first();

    expect($item->stock)->toHaveCount(1)
        ->and($item->stock->first()->warehouseId)->toBe(1)
        ->and($item->stock->first()->quantity)->toBe(40);
});

test('fetches an item whose only store stock is sent as an object', function () {
    $response = fixtures()->response()->item()->files('fetch');
    $response['stock']['stores'] = ['store_id' => 1, 'stock' => 40, 'alert' => 0];

    Http::fake(mockResponse($response));

    $item = Item::fetch(ItemData::make(['id' => 1542]))->execute()->get();

    expect($item->stock)->toHaveCount(1)
        ->and($item->stock->first()->warehouseId)->toBe(1)
        ->and($item->stock->first()->quantity)->toBe(40);
});

test('fetches an invoice whose only item and payment are sent as objects', function () {
    $response = fixtures()->response()->invoice()->files('fetch_full');
    $response['items'] = $response['items'][0];
    $response['payments'] = $response['payments'][0];

    Http::fake(mockResponse($response));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    expect($invoice->items)->toHaveCount(1)
        ->and($invoice->items->first()->id)->toBe(243055047)
        ->and($invoice->items->first()->price)->toBe(3000)
        ->and($invoice->payments)->toHaveCount(1)
        ->and($invoice->payments->first()->method)->toBe(PaymentMethodEnum::MONEY)
        ->and($invoice->payments->first()->amount)->toBe(3000);
});
