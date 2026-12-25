<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Actions;

use CsarCrr\InvoicingIntegration\Configuration\ProviderConfigurationService;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldFindItemStock;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldMoveItemStock;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldTransferItemStock;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Provider\Vendus\ItemStock\Find as VendusFind;
use CsarCrr\InvoicingIntegration\Provider\Vendus\ItemStock\Move as VendusMove;
use CsarCrr\InvoicingIntegration\Provider\Vendus\ItemStock\Transfer as VendusTransfer;
use CsarCrr\InvoicingIntegration\Provider\Moloni\ItemStock\Find as MoloniFind;
use CsarCrr\InvoicingIntegration\Provider\Moloni\ItemStock\Move;
use CsarCrr\InvoicingIntegration\Provider\Moloni\ItemStock\Transfer as MoloniTransfer;

final class ItemStockAction
{
    public function __construct(
        protected ProviderConfigurationService $provider
    ) {}

    public function move(StockMovementData $movement): ShouldMoveItemStock
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusMove($movement),
            Provider::MOLONI => new Move($movement),
        };
    }

    public function transfer(StockMovementData $movement): ShouldTransferItemStock
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusTransfer($movement),
            Provider::MOLONI => new MoloniTransfer($movement),
        };
    }

    public function find(?StockMovementData $movement = null): ShouldFindItemStock
    {
        return match ($this->provider->getProvider()) {
            Provider::VENDUS => new VendusFind($movement),
            Provider::MOLONI => new MoloniFind($movement),
        };
    }
}
