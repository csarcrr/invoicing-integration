<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Warehouse;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldCreateWarehouse;
use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Create extends Warehouse implements ShouldCreateWarehouse
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(WarehouseData $warehouse)
    {
        $this->data = $warehouse;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<string, mixed> $store */
        $store = $response->json();

        $this->data = $this->toSentWarehouseData($store);

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    public function get(): WarehouseData
    {
        return $this->data;
    }

    protected function buildUrl(): void
    {
        $this->url = 'stores';
    }

    protected function buildPayload(): void
    {
        $this->buildName();
        $this->buildType();

        if (! is_null($this->data->address)) {
            $this->payload->put('address', $this->data->address);
        }

        if (! is_null($this->data->city)) {
            $this->payload->put('local', $this->data->city);
        }

        if (! is_null($this->data->postalCode)) {
            $this->payload->put('postalcode', $this->data->postalCode);
        }

        if (! is_null($this->data->phone)) {
            $this->payload->put('phone', $this->data->phone);
        }

        if (! is_null($this->data->email)) {
            $this->payload->put('email', $this->data->email);
        }
    }

    protected function buildName(): void
    {
        $this->payload->put('title', $this->data->name);
    }

    protected function buildType(): void
    {
        $this->payload->put('type', 'warehouse');
    }

    /**
     * @param  array<string, mixed>  $store
     */
    protected function toSentWarehouseData(array $store): WarehouseData
    {
        $returned = $this->toWarehouseData($store);
        $sent = collect($this->data->toArray())->whereNotNull()->all();

        return WarehouseData::make(['id' => $returned->id] + $sent + $returned->toArray())->additional($returned->getAdditionalData());
    }
}
