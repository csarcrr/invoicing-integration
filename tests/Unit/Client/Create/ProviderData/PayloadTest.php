<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Client;
use Spatie\LaravelData\Optional;

it('sends only the client fields that are set', function (Provider $provider) {
    $payload = Client::create(ClientData::from([
        'name' => 'Alberto Albertino',
        'vat' => '223098091',
        'address' => 'Rua das Flores 125',
        'city' => 'Porto',
    ]))->getPayload()->toArray();

    expect($payload)->each->not->toBeInstanceOf(Optional::class)
        ->and($payload)->not->toHaveKey('irs_retention')
        ->and($payload)->not->toHaveKey('send_email');
})->with('providers');
