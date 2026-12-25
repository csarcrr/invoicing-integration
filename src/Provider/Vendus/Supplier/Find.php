<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFindSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier;
use CsarCrr\InvoicingIntegration\Provider\Vendus\WrapsSingleEntries;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use CsarCrr\InvoicingIntegration\Traits\HasSearch;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Find extends Supplier implements ShouldFindSupplier
{
    use DetectsNoData;
    use HasPaginator;
    use HasSearch;
    use WrapsSingleEntries;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var Collection<int, SupplierData> */
    protected Collection $list;

    public function __construct(?SupplierData $supplier = null)
    {
        $this->data = $supplier ?? new SupplierData;
        $this->payload = collect();
        $this->list = collect();

        $this->buildUrl();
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

        /** @var list<array<string, mixed>>|array<string, mixed> $suppliers */
        $suppliers = $response->json();

        $this->updatePaginationDetails($response);
        $this->updateResults($suppliers);

        return $this;
    }

    /**
     * @return Collection<int, SupplierData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        $filters = collect([
            'page' => $this->getCurrentPage(),
            'q' => $this->search,
            'fiscal_id' => $this->data->vat,
            'name' => $this->data->name,
        ]);

        $this->payload = $filters->reject(fn (mixed $value): bool => is_null($value));

        return $this->payload;
    }

    protected function buildUrl(): void
    {
        $this->url = 'suppliers';
    }

    protected function updatePaginationDetails(Response $response): void
    {
        $this->totalPages((int) $response->header('X-Paginator-Pages') ?: 1);
    }

    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $suppliers
     */
    protected function updateResults(array $suppliers): void
    {
        $entries = $this->toEntries($suppliers);
        $this->list = collect($entries)->map(fn (array $supplier) => $this->toSupplierData($supplier))->values();
    }
}
