<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Facades;

use CsarCrr\InvoicingIntegration\Actions\SalesmanAction;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Salesman\ShouldFindSalesman;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ShouldFindSalesman find()
 *
 * @see \CsarCrr\InvoicingIntegration\Actions\SalesmanAction
 */
class Salesman extends Facade
{
    public static function getFacadeAccessor(): string
    {
        return SalesmanAction::class;
    }
}
