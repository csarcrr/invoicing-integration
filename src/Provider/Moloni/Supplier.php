<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni;

use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Provider\Base;
use Illuminate\Support\Str;

use function collect;

/** @extends Base<SupplierData> */
abstract class Supplier extends Base
{
    use MapsEmptyStrings;

    /**
     * @param  array<string, mixed>  $supplier
     */
    protected function toSupplierData(array $supplier): SupplierData
    {
        $country = Str::upper($supplier['country']['iso_3166_1'] ?? '');

        $additionalData = collect($supplier)
            ->except(['supplier_id', 'name', 'vat', 'email', 'phone', 'website', 'address', 'city', 'zip_code', 'country'])
            ->toArray();

        return SupplierData::make([
            'id' => (int) $supplier['supplier_id'],
            'name' => $this->nullWhenEmpty($supplier['name'] ?? null),
            'vat' => $this->nullWhenEmpty($supplier['vat'] ?? null),
            'email' => $this->nullWhenEmpty($supplier['email'] ?? null),
            'phone' => $this->nullWhenEmpty($supplier['phone'] ?? null),
            'website' => $this->nullWhenEmpty($supplier['website'] ?? null),
            'address' => $this->nullWhenEmpty($supplier['address'] ?? null),
            'city' => $this->nullWhenEmpty($supplier['city'] ?? null),
            'postalCode' => $this->nullWhenEmpty($supplier['zip_code'] ?? null),
            'country' => $country === '' ? null : $country,
        ])->additional($additionalData);
    }
}
