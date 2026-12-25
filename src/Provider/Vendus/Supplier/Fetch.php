<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFetchSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Fetch extends Supplier implements ShouldFetchSupplier
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(SupplierData $supplier)
    {
        $this->data = $supplier;
        $this->payload = collect();

        $this->buildUrl();
    }

    public function execute(): static
    {
        $response = Http::provider()->get($this->getUrl());

        Http::handleUnwantedFailures($response);

        /** @var array<string, mixed> $supplier */
        $supplier = $response->json();

        $this->data = $this->toSupplierData($supplier);

        return $this;
    }

    public function get(): SupplierData
    {
        return $this->data;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    protected function buildUrl(): void
    {
        throw_if(! is_int($this->data->id), InvalidArgumentException::class, 'Supplier ID is required.');

        $this->url = "suppliers/{$this->data->id}";
    }
}
