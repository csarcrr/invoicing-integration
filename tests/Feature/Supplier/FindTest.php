<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;
use Illuminate\Support\Facades\Http;

test('maps each listed supplier onto SupplierData', function () {
    Http::fake(mockResponse(fixtures()->response()->supplier()->files('find')));

    $suppliers = Supplier::find()->execute()->get();

    expect($suppliers)->toHaveCount(2)
        ->and($suppliers->first()->id)->toBe(1234)
        ->and($suppliers->first()->name)->toBe('Acme Supplies')
        ->and($suppliers->last()->id)->toBe(1235)
        ->and($suppliers->last()->name)->toBe('Beta Supplies');
})->with('providers');

test('returns an empty list when the provider has no suppliers', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'A001', 'message' => 'No data']]], 404),
        Provider::MOLONI => mockResponse([]),
    });

    expect(Supplier::find()->execute()->get())->toBeEmpty();
})->with('providers');
