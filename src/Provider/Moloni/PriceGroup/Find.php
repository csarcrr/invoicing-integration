<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\PriceGroup;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldFindPriceGroup;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find implements ShouldFindPriceGroup
{
    use HasPaginator;

    /** @var Collection<int, PriceGroupData> */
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

        $this->list = collect($results)->map(fn (array $priceGroup) => $this->toPriceGroupData($priceGroup))->values();

        return $this;
    }

    public function getUrl(): string
    {
        return 'PriceClasses/getAll';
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
     * @return Collection<int, PriceGroupData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    /**
     * @param  array<string, mixed>  $priceGroup
     */
    protected function toPriceGroupData(array $priceGroup): PriceGroupData
    {
        return PriceGroupData::make([
            'id' => (int) $priceGroup['price_class_id'],
            'name' => $priceGroup['title'],
        ])->additional(collect($priceGroup)->except(['price_class_id', 'title'])->toArray());
    }
}
