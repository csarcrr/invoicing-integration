<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldCreatePriceGroup;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldFindPriceGroup;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;

it('returns the price group operation contracts', function (Provider $provider) {
    expect(PriceGroup::create(PriceGroupData::make([])))->toBeInstanceOf(ShouldCreatePriceGroup::class)
        ->and(PriceGroup::find())->toBeInstanceOf(ShouldFindPriceGroup::class);
})->with('providers');
