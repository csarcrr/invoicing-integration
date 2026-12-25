<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\User;
use Illuminate\Support\Facades\Http;

test('maps user find responses and keeps additional data', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->user()->files('find')));

    $user = User::find()->execute()->get()->first();

    expect($user->id)->toBe(10)
        ->and($user->name)->toBe('Ana Silva')
        ->and($user->email)->toBe('owner@acme.test')
        ->and($user->getAdditionalData())->not->toBeEmpty();
})->with('providers');
