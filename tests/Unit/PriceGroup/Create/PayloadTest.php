<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;

it('builds the price group create request', function (Provider $provider) {
    $operation = PriceGroup::create(PriceGroupData::make(['name' => 'Retail'])->additional(['is_default' => true]));

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'products/pricegroups',
        Provider::MOLONI => 'PriceClasses/insert',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['title' => 'Retail', 'is_default' => true],
        Provider::MOLONI => ['title' => 'Retail'],
    });
})->with('providers');
