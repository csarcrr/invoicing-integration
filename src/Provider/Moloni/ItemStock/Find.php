<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\ItemStock;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldFindItemStock;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Provider\Moloni\MapsEmptyStrings;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;
use function is_null;

class Find implements ShouldFindItemStock
{
    use HasPaginator;
    use MapsEmptyStrings;

    /** @var Collection<int, StockMovementData> */
    protected Collection $list;

    public function __construct(protected ?StockMovementData $movement = null)
    {
        $this->list = collect();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<int, array<string, mixed>> $results */
        $results = $response->json();

        $this->list = collect($results)->map(fn (array $movement) => $this->toStockMovementData($movement))->values();

        return $this;
    }

    public function getUrl(): string
    {
        return 'productStocks/getAll';
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return collect([
            'warehouse_id' => $this->movement?->warehouseId,
            'qty' => $this->perPage,
            'offset' => ($this->getCurrentPage() - 1) * $this->perPage,
        ])->reject(fn (mixed $value): bool => is_null($value));
    }

    /**
     * @return Collection<int, StockMovementData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    /**
     * @param  array<string, mixed>  $movement
     */
    protected function toStockMovementData(array $movement): StockMovementData
    {
        $quantity = $movement['qty'] + 0;
        $isEmpty = (float) $quantity === 0.0;

        $mappedKeys = collect(['product_stock_id', 'product_id', 'movement_date', 'warehouse_id', 'notes'])
            ->when(! $isEmpty, fn (Collection $keys) => $keys->push('qty'));

        return StockMovementData::make([
            'id' => (int) $movement['product_stock_id'],
            'itemId' => $this->toItemId($movement),
            'quantity' => $isEmpty ? null : $quantity,
            'date' => isset($movement['movement_date']) ? Carbon::parse($movement['movement_date']) : null,
            'warehouseId' => (int) $movement['warehouse_id'],
            'notes' => $this->nullWhenEmpty($movement['notes'] ?? null),
        ])->additional(collect($movement)->except($mappedKeys->all())->toArray());
    }

    /**
     * @param  array<string, mixed>  $movement
     */
    protected function toItemId(array $movement): ?int
    {
        $productId = $movement['product_id'] ?? $movement['product']['product_id'] ?? null;

        return is_null($productId) ? null : (int) $productId;
    }
}
