<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Facades\PriceGroup;
use Illuminate\Support\Facades\Http;

test('maps each listed price group onto PriceGroupData', function () {
    Http::fake(mockResponse(fixtures()->response()->priceGroup()->files('find')));

    $priceGroups = PriceGroup::find()->execute()->get();

    expect($priceGroups)->toHaveCount(2)
        ->and($priceGroups->last()->id)->toBe(55)
        ->and($priceGroups->last()->name)->toBe('VIP');
})->with('providers');
