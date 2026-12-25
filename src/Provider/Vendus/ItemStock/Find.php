<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\ItemStock;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldFindItemStock;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\WrapsSingleEntries;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Find implements ShouldFindItemStock
{
    use DetectsNoData;
    use HasPaginator;
    use WrapsSingleEntries;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var Collection<int, StockMovementData> */
    protected Collection $list;

    public function __construct(protected ?StockMovementData $movement = null)
    {
        $this->payload = collect();
        $this->list = collect();
    }

    public function execute(): static
    {
        $response = Http::provider()->get($this->getUrl(), $this->getPayload()->toArray());

        if ($this->hasNoData($response)) {
            $this->updatePaginationDetails($response);
            $this->updateResults([]);

            return $this;
        }

        Http::handleUnwantedFailures($response);

        /** @var list<array<string, mixed>>|array<string, mixed> $movements */
        $movements = $response->json();

        $this->updatePaginationDetails($response);
        $this->updateResults($movements);

        return $this;
    }

    /**
     * @return Collection<int, StockMovementData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    public function getUrl(): string
    {
        return 'products/stockmovements';
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        $filters = collect([
            'page' => $this->getCurrentPage(),
            'store_id' => $this->movement?->warehouseId,
        ]);

        $this->payload = $filters->reject(fn (mixed $value): bool => is_null($value));

        return $this->payload;
    }

    protected function updatePaginationDetails(Response $response): void
    {
        $this->totalPages((int) $response->header('X-Paginator-Pages') ?: 1);
    }

    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $movements
     */
    protected function updateResults(array $movements): void
    {
        $entries = $this->toEntries($movements);
        $this->list = collect($entries)->map(fn (array $movement) => $this->toStockMovementData($movement))->values();
    }

    /**
     * @param  array<string, mixed>  $movement
     */
    protected function toStockMovementData(array $movement): StockMovementData
    {
        $quantity = $this->toQuantity($movement['qty'] ?? null);
        $mappedKeys = is_null($quantity) ? ['date', 'time', 'obs'] : ['qty', 'date', 'time', 'obs'];
        $additional = collect($movement)->except($mappedKeys)->toArray();

        return StockMovementData::make([
            'quantity' => $quantity,
            'date' => $this->toDate($movement),
            'warehouseId' => $this->movement?->warehouseId,
            'notes' => ($movement['obs'] ?? null) ?: null,
        ])->additional($additional);
    }

    protected function toQuantity(mixed $quantity): int|float|null
    {
        if (! is_numeric($quantity) || (float) $quantity === 0.0) {
            return null;
        }

        return $quantity + 0;
    }

    /**
     * @param  array<string, mixed>  $movement
     */
    protected function toDate(array $movement): ?Carbon
    {
        if (empty($movement['date'])) {
            return null;
        }

        return Carbon::parse(trim($movement['date'].' '.($movement['time'] ?? '')));
    }
}
