<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Provider\Base;

/** @extends Base<SupplierData> */
abstract class Supplier extends Base
{
    /**
     * @param  array<string, mixed>  $supplier
     */
    protected function toSupplierData(array $supplier): SupplierData
    {
        $additional = collect($supplier)
            ->except(['id', 'name', 'fiscal_id', 'email', 'phone', 'website', 'address', 'city', 'postalcode', 'country'])
            ->toArray();

        return SupplierData::make([
            'id' => (int) $supplier['id'],
            'name' => ($supplier['name'] ?? null) ?: null,
            'vat' => ($supplier['fiscal_id'] ?? null) ?: null,
            'email' => ($supplier['email'] ?? null) ?: null,
            'phone' => ($supplier['phone'] ?? null) ?: null,
            'website' => ($supplier['website'] ?? null) ?: null,
            'address' => ($supplier['address'] ?? null) ?: null,
            'city' => ($supplier['city'] ?? null) ?: null,
            'postalCode' => ($supplier['postalcode'] ?? null) ?: null,
            'country' => ($supplier['country'] ?? null) ?: null,
        ])->additional($additional);
    }
}
