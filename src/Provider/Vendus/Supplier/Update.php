<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldUpdateSupplier;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Update extends Create implements ShouldUpdateSupplier
{
    public function execute(): static
    {
        $response = Http::provider()->patch($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<string, mixed> $supplier */
        $supplier = $response->json();

        $this->data = $this->toSupplierData($supplier);

        return $this;
    }

    protected function buildUrl(): void
    {
        throw_if(! is_int($this->data->id), InvalidArgumentException::class, 'Supplier ID is required.');

        $this->url = "suppliers/{$this->data->id}";
    }
}
