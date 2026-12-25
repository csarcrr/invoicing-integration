<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Enums\ItemType;

trait ParsesItemType
{
    protected function toItemType(mixed $typeId): ?ItemType
    {
        return match ($typeId) {
            'P' => ItemType::Product,
            'S' => ItemType::Service,
            'O' => ItemType::Other,
            'I' => ItemType::Tax,
            'E' => ItemType::SpecialTax,
            default => null,
        };
    }
}
