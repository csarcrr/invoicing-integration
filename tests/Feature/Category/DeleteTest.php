<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Category;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

test('deletes a category', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->category()->files('delete')));

    Category::delete(CategoryData::make(['id' => 1]))->execute();

    Http::assertSent(fn (Request $request) => match ($provider) {
        Provider::VENDUS => $request->method() === 'PATCH' && Str::endsWith($request->url(), 'products/categories/1') && $request['status'] === 'delete',
        Provider::MOLONI => Str::contains($request->url(), 'productCategories/delete') && Str::contains($request->body(), 'category_id=1'),
    });
})->with('providers');
