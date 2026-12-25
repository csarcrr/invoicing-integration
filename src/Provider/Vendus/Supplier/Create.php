<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldCreateSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Create extends Supplier implements ShouldCreateSupplier
{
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
        $this->url = 'suppliers';
    }

    protected function buildPayload(): void
    {
        $fields = collect([
            'fiscal_id' => $this->data->vat,
            'name' => $this->data->name,
            'address' => $this->data->address,
            'city' => $this->data->city,
            'postalcode' => $this->data->postalCode,
            'country' => $this->data->country,
            'email' => $this->data->email,
            'phone' => $this->data->phone,
            'website' => $this->data->website,
            'mobile' => $this->data->getAdditionalData()['mobile'] ?? null,
        ]);

        $this->payload = $fields->reject(fn (mixed $value): bool => is_null($value));
    }
}
