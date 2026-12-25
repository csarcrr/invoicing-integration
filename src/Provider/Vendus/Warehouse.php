<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Provider\Base;

use function collect;

/** @extends Base<WarehouseData> */
abstract class Warehouse extends Base
{
    /**
     * @param  array<string, mixed>  $warehouse
     */
    protected function toWarehouseData(array $warehouse): WarehouseData
    {
        return WarehouseData::make([
            'id' => (int) $warehouse['id'],
            'name' => $warehouse['title'],
            'phone' => ($warehouse['phone'] ?? null) ?: null,
            'email' => ($warehouse['email'] ?? null) ?: null,
        ])->additional(collect($warehouse)->except(['id', 'title', 'phone', 'email'])->toArray());
    }
}
