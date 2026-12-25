<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni;

use function is_null;

trait MapsEmptyStrings
{
    protected function nullWhenEmpty(mixed $value): ?string
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
