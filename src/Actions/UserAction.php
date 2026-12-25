<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Actions;

use CsarCrr\InvoicingIntegration\Configuration\ProviderConfigurationService;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\User\ShouldFindUser;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Provider\Moloni\User\Find as MoloniFind;
use CsarCrr\InvoicingIntegration\Provider\Vendus\User\Find as VendusFind;

final class UserAction
{
    public function __construct(
        protected ProviderConfigurationService $provider
    ) {}

    public function find(): ShouldFindUser
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFind,
            Provider::MOLONI => new MoloniFind,
        };
    }
}
