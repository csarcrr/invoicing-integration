<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;
use Illuminate\Support\Facades\Http;

test('returns the created price group', function () {
    Http::fake(mockResponse(fixtures()->response()->priceGroup()->files('create')));

    $priceGroup = PriceGroup::create(PriceGroupData::make(['name' => 'VIP']))->execute()->get();

    expect($priceGroup->id)->toBe(55)
        ->and($priceGroup->name)->toBe('VIP');
})->with('providers');
