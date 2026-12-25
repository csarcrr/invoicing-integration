<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFindSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use CsarCrr\InvoicingIntegration\Traits\HasSearch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;
use function is_null;

class Find extends Supplier implements ShouldFindSupplier
{
    use HasPaginator;
    use HasSearch;

    /** @var Collection<int, SupplierData> */
    protected Collection $list;

    public function __construct(?SupplierData $supplier = null)
    {
        $this->data = $supplier ?? SupplierData::from([]);
        $this->list = collect();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<int, array<string, mixed>> $results */
        $results = $response->json();

        $this->list = collect($results)->map(fn (array $supplier) => $this->toSupplierData($supplier))->values();

        return $this;
    }

    public function getUrl(): string
    {
        return match ($this->searchFilter()->keys()->first()) {
            'search' => 'suppliers/getBySearch',
            'vat' => 'suppliers/getByVat',
            'name' => 'suppliers/getByName',
            'number' => 'suppliers/getByNumber',
            default => 'suppliers/getAll',
        };
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->searchFilter()->merge([
            'qty' => $this->perPage,
            'offset' => ($this->getCurrentPage() - 1) * $this->perPage,
        ]);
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
    protected function searchFilter(): Collection
    {
        return collect([
            'search' => $this->search,
            'vat' => $this->data->vat,
            'name' => $this->data->name,
            'number' => $this->data->getAdditionalData()['number'] ?? null,
        ])->reject(fn (mixed $value): bool => is_null($value))->take(1);
    }
}
