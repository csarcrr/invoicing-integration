<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Tax;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Tax\ShouldFindTax;
use CsarCrr\InvoicingIntegration\Data\TaxData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Tax;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find extends Tax implements ShouldFindTax
{
    use DetectsNoData;

    /** @var Collection<int, TaxData> */
    protected Collection $list;

    public function __construct()
    {
        $this->list = collect();

        $this->buildUrl();
    }

    public function execute(): static
    {
        $response = Http::provider()->get($this->getUrl());

        if ($this->hasNoData($response)) {
            $this->list = collect();

            return $this;
        }

        Http::handleUnwantedFailures($response);

        /** @var array<int, array<string, mixed>> $results */
        $results = $response->json();

        $this->list = collect($results)->map(fn (array $tax) => $this->toTaxData($tax))->values();

        return $this;
    }

    /**
     * @return Collection<int, TaxData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    protected function buildUrl(): void
    {
        $this->url = 'taxes';
    }
}
