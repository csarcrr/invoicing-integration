<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Actions;

use CsarCrr\InvoicingIntegration\Configuration\ProviderConfigurationService;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFetchCompany;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFindCompany;
use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Company\Fetch as MoloniFetch;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Company\Find;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Company\Fetch as VendusFetch;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Company\Find as VendusFind;

final class CompanyAction
{
    public function __construct(
        protected ProviderConfigurationService $provider
    ) {}

    public function find(): ShouldFindCompany
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFind,
            Provider::MOLONI => new Find,
        };
    }

    public function fetch(CompanyData $company): ShouldFetchCompany
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFetch($company),
            Provider::MOLONI => new MoloniFetch($company),
        };
    }
}
