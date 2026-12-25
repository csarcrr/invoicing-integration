<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\TaxData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Facades\Tax;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

test('maps the provider response onto a list of TaxData', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->tax()->files('response_multiple')));

    $list = Tax::find()->execute()->get();

    expect($list)->toHaveCount(match ($provider) {
        Provider::VENDUS => 4,
        Provider::MOLONI => 5,
    })
        ->and($list->first())->toBeInstanceOf(TaxData::class)
        ->and($list->first()->id)->toBe(match ($provider) {
            Provider::VENDUS => null,
            Provider::MOLONI => 3951102,
        })
        ->and($list->first()->name)->toBe('IVA Normal')
        ->and($list->first()->rate)->toBe(23.0)
        ->and($list->first()->fiscalZone)->toBe('PT');
})->with('providers');

test('maps the provider vat type onto the tax type', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->tax()->files('response_multiple')));

    expect(Tax::find()->execute()->get()->pluck('type')->toArray())->toBe(match ($provider) {
        Provider::VENDUS => [
            ItemTax::NORMAL,
            ItemTax::INTERMEDIATE,
            ItemTax::REDUCED,
            ItemTax::EXEMPT,
        ],
        Provider::MOLONI => [
            ItemTax::NORMAL,
            ItemTax::REDUCED,
            ItemTax::NORMAL,
            ItemTax::EXEMPT,
            null,
        ],
    });
})->with('providers');

test('maps the provider exemption reason', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->tax()->files('response_multiple')));

    expect(Tax::find()->execute()->get()->pluck('exemptionReason')->toArray())->toBe(match ($provider) {
        Provider::VENDUS => [null, null, null, null],
        Provider::MOLONI => [null, null, null, 'M07', null],
    });
})->with('providers');

test('keeps the provider tax code as additional data', function (Provider $provider) {
    if ($provider === Provider::MOLONI) {
        $this->markTestSkipped('Moloni taxes have a numeric id, mapped onto TaxData.');
    }

    Http::fake(mockResponse(fixtures()->response()->tax()->files('response_multiple')));

    expect(Tax::find()->execute()->get()->first()->getAdditionalData())->toBe(['id' => 'NOR']);
})->with('providers');

test('sends the request to the taxes endpoint', function (Provider $provider) {
    Http::fake(mockResponse([]));

    Tax::find()->execute();

    Http::assertSent(fn (Request $request) => match ($provider) {
        Provider::VENDUS => $request->method() === 'GET' && Str::endsWith($request->url(), '/taxes'),
        Provider::MOLONI => Str::contains($request->url(), 'taxes/getAll'),
    });
})->with('providers');

test('returns an empty list when the provider has no taxes', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'A001', 'message' => 'No data']]], 404),
        Provider::MOLONI => mockResponse([]),
    });

    expect(Tax::find()->execute()->get())->toBeEmpty();
})->with('providers');

test('sends the request for the hidden taxes', function (Provider $provider) {
    Http::fake(mockResponse([]));

    Tax::find()->withHidden()->execute();

    Http::assertSent(fn (Request $request) => match ($provider) {
        Provider::VENDUS => Str::endsWith($request->url(), '/taxes?all=yes'),
        Provider::MOLONI => Str::contains($request->url(), 'taxes/getAll')
            && Str::contains($request->body(), 'with_invisible=1'),
    });
})->with('providers');
