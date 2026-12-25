<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\UserData;
use CsarCrr\InvoicingIntegration\Provider\Base;

/** @extends Base<UserData> */
abstract class User extends Base
{
    /**
     * @param  array<string, mixed>  $user
     */
    protected function toUserData(array $user): UserData
    {
        $additional = collect($user)->except(['id', 'name', 'email'])->toArray();

        return UserData::make([
            'id' => (int) $user['id'],
            'name' => ($user['name'] ?? null) ?: null,
            'email' => ($user['email'] ?? null) ?: null,
        ])->additional($additional);
    }
}
