<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Company;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFetchCompany;
use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Base;
use CsarCrr\InvoicingIntegration\Provider\Moloni\MapsEmptyStrings;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

use function collect;
use function is_null;
use function throw_if;

/** @extends Base<CompanyData> */
class Fetch extends Base implements ShouldFetchCompany
{
    use DetectsNoData;
    use MapsEmptyStrings;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(CompanyData $company)
    {
        $this->data = $company;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if($this->hasNoData($response), RequestFailedException::class, 'Company not found.');

        /** @var array<string, mixed> $company */
        $company = $response->json();

        $this->data = CompanyData::make([
            'id' => (int) $company['company_id'],
            'name' => $this->nullWhenEmpty($company['name'] ?? null),
            'vat' => $this->nullWhenEmpty($company['vat'] ?? null),
        ])->additional(collect($company)->except(['company_id', 'name', 'vat'])->toArray());

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    public function get(): CompanyData
    {
        return $this->data;
    }

    protected function buildUrl(): void
    {
        $this->url = 'companies/getOne';
    }

    protected function buildPayload(): void
    {
        throw_if(is_null($this->data->id), InvalidArgumentException::class, 'Company ID is required.');

        $this->payload->put('company_id', $this->data->id);
    }
}
