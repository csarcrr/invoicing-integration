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

it('sends the client website and price group', function (Provider $provider) {
    $payload = Client::create(ClientData::from([
        'name' => 'Alberto Albertino',
        'website' => 'https://www.dominio.pt',
        'priceGroupId' => 3,
    ]))->getPayload();

    expect($payload->get('website'))->toBe('https://www.dominio.pt')
        ->and($payload->get(match ($provider) {
            Provider::VENDUS => 'price_group_id',
            Provider::MOLONI => 'price_class_id',
        }))->toBe(3);
})->with('providers');
