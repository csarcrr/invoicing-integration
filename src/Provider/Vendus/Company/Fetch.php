<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Company;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFetchCompany;
use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Company;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Fetch extends Company implements ShouldFetchCompany
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(CompanyData $company)
    {
        $this->data = $company;
        $this->payload = collect();

        $this->buildUrl();
    }

    public function execute(): static
    {
        $response = Http::provider()->get($this->getUrl());

        Http::handleUnwantedFailures($response);

        /** @var array<string, mixed> $account */
        $account = $response->json();

        $this->data = $this->toCompanyData($account);

        return $this;
    }

    public function get(): CompanyData
    {
        return $this->data;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    protected function buildUrl(): void
    {
        throw_if(! is_int($this->data->id), InvalidArgumentException::class, 'Company ID is required.');

        $this->url = "account/{$this->data->id}";
    }
}
