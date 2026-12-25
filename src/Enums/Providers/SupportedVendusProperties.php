<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Enums\Providers;

enum SupportedVendusProperties: string
{
    case Item = 'item';
    case Client = 'client';
    case Invoice = 'invoice';

    /**
     * @return array<string>
     */
    public function properties(): array
    {
        return match ($this) {
            self::Item => ['title', 'reference', 'prices', 'description', 'type_id', 'tax', 'barcode', 'category_id', 'status', 'unit_id', 'stock', 'supplier_code'],
            self::Client => ['id', 'name', 'email', 'postalcode', 'country', 'city', 'address', 'phone', 'notes', 'default_pay_due', 'fiscal_id', 'send_email', 'irs_retention', 'external_reference', 'status', 'website', 'manager_id'],
            self::Invoice => ['id', 'type', 'number', 'amount_gross', 'amount_net', 'atcud', 'output']
        };
    }
}
