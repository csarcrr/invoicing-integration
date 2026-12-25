<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Provider\Base;

/** @extends Base<PriceGroupData> */
abstract class PriceGroup extends Base
{
    /**
     * @param  array<string, mixed>  $priceGroup
     */
    protected function toPriceGroupData(array $priceGroup): PriceGroupData
    {
        $additional = collect($priceGroup)->except(['id', 'title'])->toArray();

        return PriceGroupData::make([
            'id' => (int) $priceGroup['id'],
            'name' => $priceGroup['title'],
        ])->additional($additional);
    }
}
