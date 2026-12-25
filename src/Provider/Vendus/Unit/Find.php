<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Unit;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Unit\ShouldFindUnit;
use CsarCrr\InvoicingIntegration\Data\UnitData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\WrapsSingleEntries;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find implements ShouldFindUnit
{
    use DetectsNoData;
    use WrapsSingleEntries;

    /** @var Collection<int, UnitData> */
    protected Collection $list;

    public function __construct()
    {
        $this->list = collect();
    }

    public function execute(): static
    {
        $request = Http::provider()->get('products/units');

        if ($this->hasNoData($request)) {
            $this->list = collect();

            return $this;
        }

        Http::handleUnwantedFailures($request);

        /** @var list<array<string, mixed>>|array<string, mixed> $results */
        $results = $request->json();

        $entries = $this->toEntries($results);
        $this->list = collect($entries)->map(fn (array $unit) => UnitData::make([
            'id' => $unit['id'],
            'name' => $unit['title'],
        ]))->values();

        return $this;
    }

    /**
     * @return Collection<int, UnitData>
     */
    public function get(): Collection
    {
        return $this->list;
    }
}
