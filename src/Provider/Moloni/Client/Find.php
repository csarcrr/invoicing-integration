<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Client;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Client\ShouldFindClient;
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Enums\Property;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Helpers\Properties;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Client;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use CsarCrr\InvoicingIntegration\Traits\HasSearch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find extends Client implements ShouldFindClient
{
    use HasPaginator;
    use HasSearch;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var Collection<int, ClientData> */
    protected Collection $list;

    public function __construct(protected ?ClientData $client = null)
    {
        $this->data = $client ?? ClientData::from([]);
        $this->payload = collect();
        $this->supportedProperties = Provider::MOLONI->supportedProperties(Property::Client);
    }

    public function execute(): static
    {
        $endpoint = match ($this->searchFilter()->keys()->first()) {
            'search' => 'customers/getBySearch',
            'vat' => 'customers/getByVat',
            'email' => 'customers/getByEmail',
            'number' => 'customers/getByNumber',
            'name' => 'customers/getByName',
            default => 'customers/getAll',
        };

        $request = Http::provider()->post($endpoint, $this->getPayload()->toArray());

        Http::handleUnwantedFailures($request);

        $this->updateResults($request->json());

        return $this;
    }

    /**
     * @return Collection<int, ClientData>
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
        $this->buildSearch();
        $this->buildPagination();

        return $this->payload;
    }

    /**
     * @return Collection<string, mixed>
     */
    protected function searchFilter(): Collection
    {
        return collect([
            'search' => $this->search,
            'vat' => $this->data->vat,
            'email' => $this->data->email,
            'number' => $this->data->reference,
            'name' => $this->data->name,
        ])->filter(fn (mixed $value) => Properties::isValid($value))->take(1);
    }

    protected function buildSearch(): void
    {
        $this->searchFilter()->each(fn (mixed $value, string $key) => $this->payload->put($key, $value));
    }

    protected function buildPagination(): void
    {
        $this->payload->put('qty', $this->perPage);
        $this->payload->put('offset', ($this->getCurrentPage() - 1) * $this->perPage);
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     */
    protected function updateResults(array $results): void
    {
        $this->list = collect($results)->map(fn (array $item) => $this->toClientData(
            isset($item['customer_id']) ? (string) $item['customer_id'] : null,
            $item,
        ))->values();
    }
}
