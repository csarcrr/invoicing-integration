<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Facades;

use CsarCrr\InvoicingIntegration\Actions\ItemStockAction;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldFindItemStock;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldMoveItemStock;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldTransferItemStock;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ShouldMoveItemStock move(StockMovementData $movement)
 * @method static ShouldTransferItemStock transfer(StockMovementData $movement)
 * @method static ShouldFindItemStock find(?StockMovementData $movement = null)
 *
 * @see \CsarCrr\InvoicingIntegration\Actions\ItemStockAction
 */
class ItemStock extends Facade
{
    public static function getFacadeAccessor(): string
    {
        return ItemStockAction::class;
    }
}
