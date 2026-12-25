<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni;

use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;

use function collect;

trait ResolvesItemTax
{
    protected function resolveItemTax(mixed $taxId, mixed $vatType): ?ItemTax
    {
        /** @var array<string, array{id: mixed}> $configuredTaxes */
        $configuredTaxes = $this->getConfig()->get('taxes', []);

        $configuredKey = collect($configuredTaxes)
            ->search(fn (array $configured): bool => (int) $configured['id'] === (int) $taxId);

        if ($configuredKey !== false) {
            return ItemTax::from($configuredKey);
        }

        return ItemTax::tryFrom((string) $vatType);
    }
}
