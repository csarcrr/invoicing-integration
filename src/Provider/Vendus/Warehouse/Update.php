<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Warehouse;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldUpdateWarehouse;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Update extends Create implements ShouldUpdateWarehouse
{
    public function execute(): static
    {
        $response = Http::provider()->patch($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<string, mixed> $store */
        $store = $response->json();

        $this->data = $this->toSentWarehouseData($store);

        return $this;
    }

    protected function buildUrl(): void
    {
        throw_if(! is_int($this->data->id), InvalidArgumentException::class, 'Warehouse ID is required.');

        $this->url = "stores/{$this->data->id}";
    }

    protected function buildName(): void
    {
        if (is_null($this->data->name)) {
            return;
        }

        $this->payload->put('title', $this->data->name);
    }

    protected function buildType(): void {}
}
