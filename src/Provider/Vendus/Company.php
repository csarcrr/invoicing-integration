<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Provider\Base;

use function collect;

/** @extends Base<CompanyData> */
abstract class Company extends Base
{
    /**
     * @param  array<string, mixed>  $account
     */
    protected function toCompanyData(array $account): CompanyData
    {
        return CompanyData::make([
            'id' => (int) $account['id'],
            'name' => $account['company'],
            'vat' => $account['fiscal_id'] ?? null,
        ])->additional(collect($account)->except(['id', 'company', 'fiscal_id'])->toArray());
    }
}
