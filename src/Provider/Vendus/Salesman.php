<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\SalesmanData;
use CsarCrr\InvoicingIntegration\Provider\Base;

/** @extends Base<SalesmanData> */
abstract class Salesman extends Base
{
    /**
     * @param  array<string, mixed>  $salesman
     */
    protected function toSalesmanData(array $salesman): SalesmanData
    {
        $additional = collect($salesman)->except(['id', 'name'])->toArray();

        return SalesmanData::make([
            'id' => (int) $salesman['id'],
            'name' => ($salesman['name'] ?? null) ?: null,
        ])->additional($additional);
    }
}
