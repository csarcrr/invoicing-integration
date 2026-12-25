<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Category;

it('builds the category delete request', function (Provider $provider) {
    $operation = Category::delete(CategoryData::make(['id' => 7]));

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'products/categories/7',
        Provider::MOLONI => 'productCategories/delete',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['status' => 'delete'],
        Provider::MOLONI => ['category_id' => 7],
    });
})->with('providers');
