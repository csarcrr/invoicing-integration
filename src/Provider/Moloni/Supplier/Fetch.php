<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFetchSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

use function collect;
use function is_null;
use function throw_if;

class Fetch extends Supplier implements ShouldFetchSupplier
{
    use DetectsNoData;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(SupplierData $supplier)
    {
        $this->data = $supplier;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if($this->hasNoData($response), RequestFailedException::class, 'Supplier not found.');

        $this->data = $this->toSupplierData($response->json());

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    public function get(): SupplierData
    {
        return $this->data;
    }

    protected function buildUrl(): void
    {
        $this->url = 'suppliers/getOne';
    }

    protected function buildPayload(): void
    {
        throw_if(is_null($this->data->id), InvalidArgumentException::class, 'Supplier ID is required.');

        $this->payload->put('supplier_id', $this->data->id);
    }
}
