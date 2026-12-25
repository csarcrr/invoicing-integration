<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

it('sends the supplier country', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->supplier()->files('create')));

    Supplier::create(SupplierData::make(['name' => 'Acme Supplies', 'country' => 'ES']))->execute();

    Http::assertSent(fn (Request $request) => match ($provider) {
        Provider::VENDUS => Str::contains($request->url(), 'suppliers') && $request['country'] === 'ES',
        Provider::MOLONI => Str::contains($request->url(), 'suppliers/insert') && $request['country_id'] === 70,
    });
})->with('providers');
