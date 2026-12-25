<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;

it('builds the create url', function (Provider $provider) {
    $create = Warehouse::create(WarehouseData::make(['name' => 'Loja']));

    match ($provider) {
        Provider::VENDUS => expect($create->getUrl())->toBe('stores'),
        Provider::MOLONI => expect($create->getUrl())->toBe('warehouses/insert'),
    };
})->with('providers');

it('builds the payload from the warehouse data', function (Provider $provider) {
    $payload = Warehouse::create(WarehouseData::make([
        'name' => 'Armazém Principal',
        'address' => 'Rua Nova de Mil Fontes, 35',
        'city' => 'Setúbal',
        'postalCode' => '1100-234',
    ]))->getPayload()->toArray();

    match ($provider) {
        Provider::VENDUS => expect($payload)->toBe([
            'title' => 'Armazém Principal',
            'type' => 'warehouse',
            'address' => 'Rua Nova de Mil Fontes, 35',
            'local' => 'Setúbal',
            'postalcode' => '1100-234',
        ]),
        Provider::MOLONI => expect($payload)->toBe([
            'title' => 'Armazém Principal',
            'address' => 'Rua Nova de Mil Fontes, 35',
            'city' => 'Setúbal',
            'zip_code' => '1100-234',
        ]),
    };
})->with('providers');

it('does not send the country to Vendus', function () {
    mockConfiguration(Provider::VENDUS);

    $payload = Warehouse::create(WarehouseData::make(['name' => 'Loja', 'country' => 'PT']))->getPayload();

    expect($payload->has('country'))->toBeFalse();
});

it('leaves out the fields that are not set', function (Provider $provider) {
    $keys = Warehouse::create(WarehouseData::make(['name' => 'Loja']))->getPayload()->keys()->all();

    expect($keys)->toBe(match ($provider) {
        Provider::VENDUS => ['title', 'type'],
        Provider::MOLONI => ['title'],
    });
})->with('providers');

it('sends the code from the additional data', function (Provider $provider) {
    $payload = Warehouse::create(WarehouseData::make(['name' => 'Loja'])->additional(['code' => 'ARM1']))->getPayload();

    match ($provider) {
        Provider::VENDUS => expect($payload->has('code'))->toBeFalse(),
        Provider::MOLONI => expect($payload->get('code'))->toBe('ARM1'),
    };
})->with('providers');

it('sends warehouse contact fields', function (Provider $provider) {
    $payload = Warehouse::create(WarehouseData::make([
        'name' => 'Loja',
        'phone' => '210000000',
        'email' => 'loja@example.com',
    ]))->getPayload();

    expect($payload->get('phone'))->toBe('210000000')
        ->and($payload->get(match ($provider) {
            Provider::VENDUS => 'email',
            Provider::MOLONI => 'contact_email',
        }))->toBe('loja@example.com');
})->with('providers');
