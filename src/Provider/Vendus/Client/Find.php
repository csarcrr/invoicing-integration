<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Client;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Client\ShouldFindClient;
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Enums\Property;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Helpers\Properties;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Client;
use CsarCrr\InvoicingIntegration\Provider\Vendus\WrapsSingleEntries;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use CsarCrr\InvoicingIntegration\Traits\HasSearch;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find extends Client implements ShouldFindClient
{
    use DetectsNoData;
    use HasPaginator;
    use HasSearch;
    use WrapsSingleEntries;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var Collection<int, ClientData> */
    protected Collection $list;

    public function __construct(protected ?ClientData $client = null)
    {
        $this->data = $client ?? ClientData::from([]);
        $this->payload = collect();
        $this->supportedProperties = Provider::VENDUS->supportedProperties(Property::Client);
    }

    public function execute(): static
    {
        $request = Http::provider()->get('/clients', $this->getPayload()->toArray());

        if ($this->hasNoData($request)) {
            $this->updatePaginationDetails($request);
            $this->updateResults([]);

            return $this;
        }

        Http::handleUnwantedFailures($request);

        $this->updatePaginationDetails($request);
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
        $this->buildPagination();
        $this->buildSearch();
        $this->buildVat();
        $this->buildName();
        $this->buildEmail();
        $this->buildReference();
        $this->buildStatus();
        $this->buildDate();

        return $this->payload;
    }

    protected function buildPagination(): void
    {
        $this->payload->put('page', $this->getCurrentPage());
    }

    protected function buildSearch(): void
    {
        if (is_null($this->search)) {
            return;
        }

        $this->payload->put('q', $this->search);
    }

    private function buildVat(): void
    {
        Properties::isValid($this->data->vat) && $this->payload->put('fiscal_id', $this->data->vat);
    }

    private function buildName(): void
    {
        Properties::isValid($this->data->name) && $this->payload->put('name', $this->data->name);
    }

    private function buildEmail(): void
    {
        Properties::isValid($this->data->email) && $this->payload->put('email', $this->data->email);
    }

    private function buildReference(): void
    {
        Properties::isValid($this->data->reference) && $this->payload->put('external_reference', $this->data->reference);
    }

    private function buildStatus(): void
    {
        Properties::isValid($this->data->status) && $this->payload->put('status', $this->data->status);
    }

    private function buildDate(): void
    {
        $this->data->date instanceof Carbon && $this->payload->put('date', $this->data->date->format('Y-m-d'));
    }

    protected function updatePaginationDetails(Response $results): void
    {
        $this->totalPages((int) $results->header('X-Paginator-Pages') ?: 1);
    }

    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $results
     */
    protected function updateResults(array $results): void
    {
        $entries = $this->toEntries($results);
        $this->list = collect($entries)->map(fn (array $item) => $this->toListedClient($item))->values();
    }

    /**
     * @param  array<string, mixed>  $client
     */
    protected function toListedClient(array $client): ClientData
    {
        $additional = collect($client)->except($this->supportedProperties)->toArray();

        return $this->toClientData($client)->additional($additional);
    }
}
