<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\TaxData;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Provider\Tax as BaseTax;

use function collect;

abstract class Tax extends BaseTax
{
    /**
     * @param  array<string, mixed>  $tax
     */
    protected function toTaxData(array $tax): TaxData
    {
        return TaxData::make([
            'name' => $tax['title'],
            'rate' => (float) $tax['rate'],
            'type' => ItemTax::tryFrom((string) $tax['id']),
            'fiscalZone' => $tax['country'] ?? null,
        ])->additional(collect($tax)->except(['title', 'rate', 'country'])->toArray());
    }
}
