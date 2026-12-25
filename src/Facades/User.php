<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Facades;

use CsarCrr\InvoicingIntegration\Actions\UserAction;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\User\ShouldFindUser;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ShouldFindUser find()
 *
 * @see \CsarCrr\InvoicingIntegration\Actions\UserAction
 */
class User extends Facade
{
    public static function getFacadeAccessor(): string
    {
        return UserAction::class;
    }
}
