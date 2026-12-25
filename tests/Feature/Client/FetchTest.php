<?php

use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Enums\DueDateTerm;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Facades\Client;
use Illuminate\Support\Facades\Http;
use Spatie\LaravelData\Optional;

test('a client get request is successful', function (Provider $provider, string $responseFixture) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($responseFixture)));

    $client = ClientData::from(['id' => 999999]);

    $data = Client::fetch($client)->execute()->get();

    expect($data->name)->toBeString()
        ->and($data->email)->toBeString()
        ->and($data->country)->toBe('PT');

    match ($provider) {
        Provider::VENDUS => expect($data->irsRetention)->toBeTrue(),
        Provider::MOLONI => expect($data->irsRetention)->toBeInstanceOf(Optional::class),
    };

    Http::assertSentCount(1);
})->with('providers', ['response']);

test('supported properties are not filled in additional data', function (Provider $provider, string $responseFixture) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($responseFixture)));

    $client = ClientData::from(['id' => 999999]);

    $data = Client::fetch($client)->execute()->get();

    expect($data->getAdditionalData())
        ->not->toHaveKey('postalCode')
        ->not->toHaveKey('postal_code')
        ->not->toHaveKey('zip_code');
})->with('providers', ['response']);

test('unsupported properties are kept in additional data', function (Provider $provider, string $responseFixture) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($responseFixture)));

    $client = ClientData::from(['id' => 999999]);

    $data = Client::fetch($client)->execute()->get();

    match ($provider) {
        Provider::VENDUS => expect($data->getAdditionalData())->toHaveKey('balance'),
        Provider::MOLONI => expect($data->getAdditionalData())->toHaveKey('contact_name'),
    };
})->with('providers', ['response']);

test('client get returns the id as a string and the default pay due as a due date term', function (Provider $provider, string $responseFixture) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($responseFixture)));

    $client = ClientData::from(['id' => 999999]);

    $data = Client::fetch($client)->execute()->get();

    match ($provider) {
        Provider::VENDUS => expect($data->id)->toBe('99999')
            ->and($data->defaultPayDue)->toBe(DueDateTerm::Days15),
        Provider::MOLONI => expect($data->id)->toBe('999999')
            ->and($data->defaultPayDue)->toBeInstanceOf(Optional::class),
    };
})->with('providers', ['response']);

test('reference and status are mapped properties', function (Provider $provider, string $responseFixture) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($responseFixture)));

    $client = ClientData::from(['id' => 999999]);

    $data = Client::fetch($client)->execute()->get();

    expect($data->reference)->toBe('AB892798/19');

    match ($provider) {
        Provider::VENDUS => expect($data->status)->toBe('active')
            ->and($data->getAdditionalData())
            ->not->toHaveKey('external_reference')
            ->not->toHaveKey('status'),
        Provider::MOLONI => expect($data->status)->toBeInstanceOf(Optional::class)
            ->and($data->getAdditionalData())
            ->not->toHaveKey('number')
            ->not->toHaveKey('customer_id'),
    };
})->with('providers', ['response']);

test('vendus client get maps a default pay due of now to the zero day term', function () {
    mockConfiguration(Provider::VENDUS);

    Http::fake(mockResponse(['id' => 99999, 'default_pay_due' => 'now']));

    $data = Client::fetch(ClientData::from(['id' => 99999]))->execute()->get();

    expect($data->defaultPayDue)->toBe(DueDateTerm::Days0);
});

it('fails when the provider has no client with the id', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'A001', 'message' => 'No data']]], 404),
        Provider::MOLONI => mockResponse([]),
    });

    Client::fetch(ClientData::from(['id' => '999999']))->execute();
})->with('providers')->throws(RequestFailedException::class);

test('maps the website and the price group', function (Provider $provider) {
    $response = fixtures()->response()->client()->files('response');

    Http::fake(mockResponse(match ($provider) {
        Provider::VENDUS => $response,
        Provider::MOLONI => [...$response, 'price_class' => ['price_class_id' => 1234]],
    }));

    $data = Client::fetch(ClientData::from(['id' => '99999']))->execute()->get();

    expect($data->website)->toBe('https://www.dominio.pt')
        ->and($data->priceGroupId)->toBe(1234)
        ->and($data->getAdditionalData())->not->toHaveKey('website');
})->with('providers');

test('maps the salesman', function (Provider $provider) {
    $response = fixtures()->response()->client()->files('response');

    Http::fake(mockResponse(match ($provider) {
        Provider::VENDUS => [...$response, 'manager_id' => '4'],
        Provider::MOLONI => [...$response, 'salesman_id' => 4],
    }));

    $data = Client::fetch(ClientData::from(['id' => '99999']))->execute()->get();

    expect($data->salesmanId)->toBe(4)
        ->and($data->getAdditionalData())->not->toHaveKey('manager_id')
        ->not->toHaveKey('salesman_id');
})->with('providers');
