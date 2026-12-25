<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Actions;

use CsarCrr\InvoicingIntegration\Configuration\ProviderConfigurationService;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldCreateWarehouse;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldFindWarehouse;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Warehouse\ShouldUpdateWarehouse;
use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Warehouse\Create as VendusCreate;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Warehouse\Find as VendusFind;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Warehouse\Update as VendusUpdate;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Warehouse\Create as MoloniCreate;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Warehouse\Find as MoloniFind;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Warehouse\Update as MoloniUpdate;

final class WarehouseAction
{
    public function __construct(
        protected ProviderConfigurationService $provider
    ) {}

    public function create(WarehouseData $warehouse): ShouldCreateWarehouse
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusCreate($warehouse),
            Provider::MOLONI => new MoloniCreate($warehouse),
        };
    }

    public function find(): ShouldFindWarehouse
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFind,
            Provider::MOLONI => new MoloniFind,
        };
    }

    public function update(WarehouseData $warehouse): ShouldUpdateWarehouse
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusUpdate($warehouse),
            Provider::MOLONI => new MoloniUpdate($warehouse),
        };
    }
}
