<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;

it('paginates price group find requests', function (Provider $provider) {
    $operation = PriceGroup::find()->page(2);

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'products/pricegroups',
        Provider::MOLONI => 'PriceClasses/getAll',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['page' => 2],
        Provider::MOLONI => ['qty' => 20, 'offset' => 20],
    });
})->with('providers');
