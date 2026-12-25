<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

trait WrapsSingleEntries
{
    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $value
     * @return array<int, array<string, mixed>>
     */
    protected function toEntries(array $value): array
    {
        return array_is_list($value) ? $value : [$value];
    }
}
