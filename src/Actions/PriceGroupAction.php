<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Actions;

use CsarCrr\InvoicingIntegration\Configuration\ProviderConfigurationService;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldCreatePriceGroup;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldFindPriceGroup;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Provider\Moloni\PriceGroup\Create as MoloniCreate;
use CsarCrr\InvoicingIntegration\Provider\Moloni\PriceGroup\Find as MoloniFind;
use CsarCrr\InvoicingIntegration\Provider\Vendus\PriceGroup\Create as VendusCreate;
use CsarCrr\InvoicingIntegration\Provider\Vendus\PriceGroup\Find as VendusFind;

final class PriceGroupAction
{
    public function __construct(
        protected ProviderConfigurationService $provider
    ) {}

    public function create(PriceGroupData $priceGroup): ShouldCreatePriceGroup
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusCreate($priceGroup),
            Provider::MOLONI => new MoloniCreate($priceGroup),
        };
    }

    public function find(): ShouldFindPriceGroup
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFind,
            Provider::MOLONI => new MoloniFind,
        };
    }
}
