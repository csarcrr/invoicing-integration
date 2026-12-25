<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Facades;

use CsarCrr\InvoicingIntegration\Actions\PriceGroupAction;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldCreatePriceGroup;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldFindPriceGroup;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ShouldCreatePriceGroup create(PriceGroupData $priceGroup)
 * @method static ShouldFindPriceGroup find()
 *
 * @see \CsarCrr\InvoicingIntegration\Actions\PriceGroupAction
 */
class PriceGroup extends Facade
{
    public static function getFacadeAccessor(): string
    {
        return PriceGroupAction::class;
    }
}
