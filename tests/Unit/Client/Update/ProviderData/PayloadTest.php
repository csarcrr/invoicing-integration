<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Client;

it('does not send the fields the client does not set', function (Provider $provider) {
    $payload = Client::update(ClientData::from([
        'id' => '99999',
        'name' => 'Alberto Albertino',
        'vat' => '223098091',
        'address' => 'Rua das Flores 125',
        'city' => 'Porto',
    ]))->getPayload();

    expect($payload->has('country_id'))->toBeFalse()
        ->and($payload->has('language_id'))->toBeFalse()
        ->and($payload->has('maturity_date_id'))->toBeFalse()
        ->and($payload->has('discount'))->toBeFalse()
        ->and($payload->has('credit_limit'))->toBeFalse()
        ->and($payload->has('delivery_method_id'))->toBeFalse()
        ->and($payload->has('payment_method_id'))->toBeFalse()
        ->and($payload->has('payment_day'))->toBeFalse()
        ->and($payload->has('salesman_id'))->toBeFalse();
})->with('providers');

it('does not send the reference when the client has none', function (Provider $provider) {
    $payload = Client::update(ClientData::from([
        'id' => '99999',
        'name' => 'Alberto Albertino',
        'vat' => '223098091',
        'address' => 'Rua das Flores 125',
        'city' => 'Porto',
    ]))->getPayload();

    expect($payload->has(match ($provider) {
        Provider::VENDUS => 'external_reference',
        Provider::MOLONI => 'number',
    }))->toBeFalse();
})->with('providers');

it('sends the client website and price group', function (Provider $provider) {
    $payload = Client::update(ClientData::from([
        'id' => '99999',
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

it('sends the client salesman', function (Provider $provider) {
    $payload = Client::update(ClientData::from([
        'id' => '99999',
        'name' => 'Alberto Albertino',
        'salesmanId' => 4,
    ]))->getPayload();

    expect($payload->get(match ($provider) {
        Provider::VENDUS => 'manager_id',
        Provider::MOLONI => 'salesman_id',
    }))->toBe(4);
})->with('providers');
