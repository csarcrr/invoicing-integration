<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\User\ShouldFindUser;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\User;

it('returns the user find contract', function (Provider $provider) {
    expect(User::find())->toBeInstanceOf(ShouldFindUser::class);
})->with('providers');
