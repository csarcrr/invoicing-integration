<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\ItemStock;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldTransferItemStock;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function throw_if;

class Transfer extends Move implements ShouldTransferItemStock
{
    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if(
            (int) $response->json('valid', 0) !== 1,
            RequestFailedException::class,
            (string) $response->json('message', 'Stock could not be transferred.')
        );

        return $this;
    }

    public function getUrl(): string
    {
        return 'productStocks/moveToWarehouse';
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        $this->buildItemId();
        $this->buildQuantity();
        $this->buildDate();
        $this->buildOptional('from_warehouse_id', $this->movement->warehouseId);
        $this->buildOptional('to_warehouse_id', $this->movement->destinationWarehouseId);
        $this->buildOptional('notes', $this->movement->notes);

        return $this->payload;
    }
}
