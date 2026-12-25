<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\ItemStock;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldMoveItemStock;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

use function collect;
use function throw_if;

class Move implements ShouldMoveItemStock
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(protected StockMovementData $movement)
    {
        $this->payload = collect();
    }

    public function execute(): static
    {
        $response = Http::provider()->post('productStocks/insert', $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if(
            (int) $response->json('valid', 0) !== 1,
            RequestFailedException::class,
            (string) $response->json('message', 'Stock could not be moved. Reply: '.$response->body())
        );

        $this->movement->id = $response->json('product_stock_id');

        return $this;
    }

    public function get(): StockMovementData
    {
        return $this->movement;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        $this->buildItemId();
        $this->buildQuantity();
        $this->buildDate();
        $this->buildOptional('warehouse_id', $this->movement->warehouseId);
        $this->buildOptional('notes', $this->movement->notes);

        return $this->payload;
    }

    protected function buildItemId(): void
    {
        throw_if(is_null($this->movement->itemId), InvalidArgumentException::class, 'Item ID is required.');

        $this->payload->put('product_id', $this->movement->itemId);
    }

    protected function buildQuantity(): void
    {
        throw_if(is_null($this->movement->quantity), InvalidArgumentException::class, 'Quantity is required.');

        $this->payload->put('qty', $this->movement->quantity);
    }

    protected function buildOptional(string $key, mixed $value): void
    {
        if (is_null($value)) {
            return;
        }

        $this->payload->put($key, $value);
    }

    protected function buildDate(): void
    {
        $this->payload->put('movement_date', ($this->movement->date ?? Carbon::now())->toDateTimeString());
    }
}
