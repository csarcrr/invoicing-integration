<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Salesman;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Salesman\ShouldFindSalesman;
use CsarCrr\InvoicingIntegration\Data\SalesmanData;
use CsarCrr\InvoicingIntegration\Provider\Moloni\MapsEmptyStrings;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find implements ShouldFindSalesman
{
    use HasPaginator;
    use MapsEmptyStrings;

    /** @var Collection<int, SalesmanData> */
    protected Collection $list;

    public function __construct()
    {
        $this->list = collect();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<int, array<string, mixed>> $results */
        $results = $response->json();

        $this->list = collect($results)->map(fn (array $salesman) => $this->toSalesmanData($salesman))->values();

        return $this;
    }

    public function getUrl(): string
    {
        return 'salesmen/getAll';
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return collect([
            'qty' => $this->perPage,
            'offset' => ($this->getCurrentPage() - 1) * $this->perPage,
        ]);
    }

    /**
     * @return Collection<int, SalesmanData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    /**
     * @param  array<string, mixed>  $salesman
     */
    protected function toSalesmanData(array $salesman): SalesmanData
    {
        return SalesmanData::make([
            'id' => (int) $salesman['salesman_id'],
            'name' => $this->nullWhenEmpty($salesman['name'] ?? null),
        ])->additional(collect($salesman)->except(['salesman_id', 'name'])->toArray());
    }
}
