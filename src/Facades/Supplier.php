<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Facades;

use CsarCrr\InvoicingIntegration\Actions\SupplierAction;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldCreateSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFetchSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFindSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldUpdateSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ShouldCreateSupplier create(SupplierData $supplier)
 * @method static ShouldFetchSupplier fetch(SupplierData $supplier)
 * @method static ShouldUpdateSupplier update(SupplierData $supplier)
 * @method static ShouldFindSupplier find(?SupplierData $supplier = null)
 *
 * @see \CsarCrr\InvoicingIntegration\Actions\SupplierAction
 */
class Supplier extends Facade
{
    public static function getFacadeAccessor(): string
    {
        return SupplierAction::class;
    }
}
