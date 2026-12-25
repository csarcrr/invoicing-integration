<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Tax;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Tax\ShouldFindTax;
use CsarCrr\InvoicingIntegration\Data\TaxData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Tax;
use CsarCrr\InvoicingIntegration\Provider\Vendus\WrapsSingleEntries;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use CsarCrr\InvoicingIntegration\Traits\HasHiddenResults;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find extends Tax implements ShouldFindTax
{
    use DetectsNoData;
    use HasHiddenResults;
    use WrapsSingleEntries;

    /** @var Collection<int, TaxData> */
    protected Collection $list;

    public function __construct()
    {
        $this->list = collect();

        $this->buildUrl();
    }

    public function execute(): static
    {
        $response = Http::provider()->get($this->getUrl(), $this->getPayload()->toArray());

        if ($this->hasNoData($response)) {
            $this->list = collect();

            return $this;
        }

        Http::handleUnwantedFailures($response);

        /** @var list<array<string, mixed>>|array<string, mixed> $results */
        $results = $response->json();

        $entries = $this->toEntries($results);
        $this->list = collect($entries)->map(fn (array $tax) => $this->toTaxData($tax))->values();

        return $this;
    }

    /**
     * @return Collection<int, TaxData>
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
        if (! $this->includesHidden) {
            return collect();
        }

        return collect(['all' => 'yes']);
    }

    protected function buildUrl(): void
    {
        $this->url = 'taxes';
    }
}
