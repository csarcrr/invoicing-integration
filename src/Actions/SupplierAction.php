<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Actions;

use CsarCrr\InvoicingIntegration\Configuration\ProviderConfigurationService;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldCreateSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFetchSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFindSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldUpdateSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier\Create as MoloniCreate;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier\Fetch as MoloniFetch;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier\Find as MoloniFind;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier\Update as MoloniUpdate;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier\Create as VendusCreate;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier\Fetch as VendusFetch;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier\Find as VendusFind;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Supplier\Update as VendusUpdate;

final class SupplierAction
{
    public function __construct(
        protected ProviderConfigurationService $provider
    ) {}

    public function create(SupplierData $supplier): ShouldCreateSupplier
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusCreate($supplier),
            Provider::MOLONI => new MoloniCreate($supplier),
        };
    }

    public function fetch(SupplierData $supplier): ShouldFetchSupplier
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFetch($supplier),
            Provider::MOLONI => new MoloniFetch($supplier),
        };
    }

    public function update(SupplierData $supplier): ShouldUpdateSupplier
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusUpdate($supplier),
            Provider::MOLONI => new MoloniUpdate($supplier),
        };
    }

    public function find(?SupplierData $supplier = null): ShouldFindSupplier
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFind($supplier),
            Provider::MOLONI => new MoloniFind($supplier),
        };
    }
}
