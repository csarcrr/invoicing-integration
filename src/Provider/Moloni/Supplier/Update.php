<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldUpdateSupplier;
use InvalidArgumentException;

use function is_null;
use function throw_if;

class Update extends Create implements ShouldUpdateSupplier
{
    protected string $failureMessage = 'Supplier could not be updated.';

    protected function buildUrl(): void
    {
        $this->url = 'suppliers/update';
    }

    protected function buildPayload(): void
    {
        throw_if(is_null($this->data->id), InvalidArgumentException::class, 'Supplier ID is required.');

        $this->payload->put('supplier_id', $this->data->id);

        parent::buildPayload();
    }
}
