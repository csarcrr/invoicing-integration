<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\User;

it('paginates user find requests', function (Provider $provider) {
    $operation = User::find()->page(2);

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'account/users',
        Provider::MOLONI => 'users/getAll',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['page' => 2],
        Provider::MOLONI => ['qty' => 20, 'offset' => 20],
    });
})->with('providers');
