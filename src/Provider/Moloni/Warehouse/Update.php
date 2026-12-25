<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Warehouse;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldUpdateWarehouse;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

use function is_null;
use function throw_if;

class Update extends Create implements ShouldUpdateWarehouse
{
    public function execute(): static
    {
        $this->buildCountry();

        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if(
            (int) $response->json('valid', 0) !== 1,
            RequestFailedException::class,
            (string) $response->json('message', 'Warehouse could not be updated.')
        );

        return $this;
    }

    protected function buildUrl(): void
    {
        $this->url = 'warehouses/update';
    }

    protected function buildPayload(): void
    {
        throw_if(is_null($this->data->id), InvalidArgumentException::class, 'Warehouse ID is required.');

        $this->payload->put('warehouse_id', $this->data->id);

        parent::buildPayload();
    }
}
