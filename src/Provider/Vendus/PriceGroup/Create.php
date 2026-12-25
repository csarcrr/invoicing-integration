<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\PriceGroup;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldCreatePriceGroup;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\PriceGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Create extends PriceGroup implements ShouldCreatePriceGroup
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(PriceGroupData $priceGroup)
    {
        $this->data = $priceGroup;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<string, mixed> $priceGroup */
        $priceGroup = $response->json();

        $this->data = $this->toPriceGroupData($priceGroup);

        return $this;
    }

    public function get(): PriceGroupData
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
        $this->url = 'products/pricegroups';
    }

    protected function buildPayload(): void
    {
        $fields = collect([
            'title' => $this->data->name,
            'is_default' => $this->data->getAdditionalData()['is_default'] ?? null,
        ]);

        $this->payload = $fields->reject(fn (mixed $value): bool => is_null($value));
    }
}
