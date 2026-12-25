<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Company;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFindCompany;
use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Company;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find extends Company implements ShouldFindCompany
{
    use DetectsNoData;

    /** @var Collection<int, CompanyData> */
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

        /** @var array<string, mixed> $account */
        $account = $response->json();

        $this->list = collect([$this->toCompanyData($account)]);

        return $this;
    }

    /**
     * @return Collection<int, CompanyData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    protected function buildUrl(): void
    {
        $this->url = 'account';
    }
}
