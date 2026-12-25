<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Warehouse;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldCreateWarehouse;
use CsarCrr\InvoicingIntegration\Data\CountryData;
use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Country\Fetch as FetchCountry;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;
use function throw_if;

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
        $this->buildCountry();

        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if(
            (int) $response->json('valid', 0) !== 1,
            RequestFailedException::class,
            (string) $response->json('message', 'Warehouse could not be created.')
        );

        $additionalData = $this->data->getAdditionalData();

        $this->data = WarehouseData::make(
            ['id' => (int) $response->json('warehouse_id')] + $this->data->toArray()
        )->additional($additionalData);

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
        $this->url = 'warehouses/insert';
    }

    protected function buildPayload(): void
    {
        if (! is_null($this->data->name)) {
            $this->payload->put('title', $this->data->name);
        }

        $code = $this->data->getAdditionalData()['code'] ?? null;

        if (! is_null($code)) {
            $this->payload->put('code', $code);
        }

        if (! is_null($this->data->address)) {
            $this->payload->put('address', $this->data->address);
        }

        if (! is_null($this->data->city)) {
            $this->payload->put('city', $this->data->city);
        }

        if (! is_null($this->data->postalCode)) {
            $this->payload->put('zip_code', $this->data->postalCode);
        }

        if (! is_null($this->data->phone)) {
            $this->payload->put('phone', $this->data->phone);
        }

        if (! is_null($this->data->email)) {
            $this->payload->put('contact_email', $this->data->email);
        }
    }

    protected function buildCountry(): void
    {
        if (is_null($this->data->country)) {
            return;
        }

        $country = (new FetchCountry(CountryData::from(['iso' => $this->data->country])))->execute()->get();

        $this->payload->put('country_id', $country->id);
    }
}
