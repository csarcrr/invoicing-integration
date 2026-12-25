<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Tax;

it('asks for the hidden taxes', function (Provider $provider) {
    $payload = Tax::find()->withHidden()->getPayload();

    expect($payload->toArray())->toBe(match ($provider) {
        Provider::VENDUS => ['all' => 'yes'],
        Provider::MOLONI => ['with_invisible' => 1],
    });
})->with('providers');

it('leaves the hidden taxes out by default', function () {
    expect(Tax::find()->getPayload())->toBeEmpty();
})->with('providers');
