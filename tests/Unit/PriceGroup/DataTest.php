<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\PriceGroupData;

it('defaults every price group field to null', function () {
    $priceGroup = PriceGroupData::make([]);

    expect($priceGroup->id)->toBeNull()
        ->and($priceGroup->name)->toBeNull();
});
