<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Exceptions\Pagination\NoMorePagesException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Facades\Client;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\LaravelData\Optional;

beforeEach(function () {
    $this->headers = ['X-Paginator-Items' => 10, 'X-Paginator-Pages' => 5];
    $this->filters = ClientData::from(['vat' => '215783920']);
});

test('getting list of clients returns expected instances', function (Provider $provider, string $fixtureName) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($fixtureName)));

    $results = Client::find($this->filters)->execute();

    expect($results->get())->toBeInstanceOf(Collection::class)
        ->and($results->get()->first())->toBeInstanceOf(ClientData::class);
})->with('providers', ['response_multiple']);

test('automagically injects provider pagination details into the request', function (Provider $provider, string $fixtureName) {
    for ($i = 0; $i < 2; $i++) {
        $response[] = fixtures()->response()->client()->files($fixtureName);
    }

    Http::fake(mockResponse($response, 200));

    Client::find($this->filters)->execute();

    Http::assertSent(function (Request $request) use ($provider) {
        return match ($provider) {
            Provider::VENDUS => Str::contains($request->url(), 'page=1'),
            Provider::MOLONI => Str::contains($request->body(), 'offset=0'),
        };
    });
})->with('providers', ['response']);

test('reports the total pages the provider returns', function (Provider $provider, string $fixtureName) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($fixtureName), 200, $this->headers));

    $results = Client::find($this->filters)->execute();

    expect($results->getTotalPages())->toBe(match ($provider) {
        Provider::VENDUS => 5,
        Provider::MOLONI => null,
    });
})->with('providers', ['response_multiple']);

test('can fetch the next page', function (Provider $provider, string $fixtureName) {
    for ($i = 0; $i < 5; $i++) {
        $response[] = fixtures()->response()->client()->files($fixtureName);
    }

    Http::fakeSequence()
        ->push($response, 200, $this->headers)
        ->push(collect($response)->take(2)->toArray(), 200, $this->headers);

    $results = Client::find($this->filters)->execute();
    $results->next()->execute();

    expect($results->getCurrentPage())->toBe(2)
        ->and($results->get()->count())->toBe(2);
})->with('providers', ['response']);

test('can go to the next page and then go back', function (Provider $provider, string $fixtureName) {
    for ($i = 0; $i < 5; $i++) {
        $response[] = fixtures()->response()->client()->files($fixtureName);
    }

    Http::fakeSequence()
        ->push($response, 200, $this->headers)
        ->push(collect($response)->take(2)->toArray(), 200, $this->headers)
        ->push($response, 200, $this->headers);

    $results = Client::find($this->filters)->execute();
    $results->next()->execute();
    $results->previous()->execute();

    expect($results->getCurrentPage())->toBe(1)
        ->and($results->get()->count())->toBe(5);
})->with('providers', ['response']);

test('maps all response fields onto the returned ClientData', function (Provider $provider, string $fixtureName) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($fixtureName)));

    $client = Client::find($this->filters)->execute()->get()->first();

    expect($client->name)->toBe('Marta Silva')
        ->and($client->email)->toBe('marta.silva@example.com')
        ->and($client->vat)->toBe('215783920')
        ->and($client->reference)->toBe('VEN-2024-001');

    match ($provider) {
        Provider::VENDUS => expect($client->emailNotification)->toBeTrue()
            ->and($client->irsRetention)->toBeFalse(),
        Provider::MOLONI => expect($client->id)->toBe('12001')
            ->and($client->country)->toBe('PT'),
    };
})->with('providers', ['response_multiple']);

test('the client date stays Optional on the returned ClientData', function (Provider $provider, string $fixtureName) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($fixtureName)));

    $client = Client::find($this->filters)->execute()->get()->first();

    expect($client->date)->toBeInstanceOf(Optional::class);
})->with('providers', ['response_multiple']);

test('absent response fields remain Optional on the returned ClientData', function (Provider $provider, string $fixtureName) {
    Http::fake(mockResponse(fixtures()->response()->client()->files($fixtureName)));

    $client = Client::find($this->filters)->execute()->get()->first();

    expect($client->id)->toBeInstanceOf(Optional::class)
        ->and($client->email)->toBeInstanceOf(Optional::class)
        ->and($client->vat)->toBeInstanceOf(Optional::class)
        ->and($client->city)->toBeInstanceOf(Optional::class)
        ->and($client->reference)->toBeInstanceOf(Optional::class);
})->with('providers', ['response_sparse']);

test('fails when attempting to go below the first page', function (Provider $provider) {
    Http::fakeSequence()
        ->push([], 200, $this->headers);

    $results = Client::find($this->filters)->execute();
    $results->page(0)->execute();
})->with('providers')->throws(NoMorePagesException::class);

test('fails when attempting to go above the known total of pages', function (Provider $provider) {
    Http::fakeSequence()
        ->push([], 200, $this->headers)
        ->push([], 200, $this->headers);

    $results = Client::find($this->filters)->execute();
    $goAbove = fn () => $results->page(10)->execute();

    match ($provider) {
        Provider::VENDUS => expect($goAbove)->toThrow(NoMorePagesException::class),
        Provider::MOLONI => expect($goAbove)->not->toThrow(NoMorePagesException::class),
    };
})->with('providers');

test('lists all moloni clients when no search criteria is set', function () {
    mockConfiguration(Provider::MOLONI);

    Http::fake(mockResponse([]));

    Client::find()->execute();

    Http::assertSent(fn (Request $request) => Str::contains($request->url(), 'customers/getAll')
        && Str::contains($request->body(), 'offset=0'));
});

test('searches moloni clients on the endpoint of the search field', function (array $filters, string $endpoint, string $body) {
    mockConfiguration(Provider::MOLONI);

    Http::fake(mockResponse([]));

    Client::find(ClientData::from($filters))->execute();

    Http::assertSent(fn (Request $request) => Str::contains($request->url(), $endpoint)
        && Str::contains($request->body(), $body));
})->with([
    'vat' => [['vat' => '215783920'], 'customers/getByVat', 'vat=215783920'],
    'email' => [['email' => 'marta@example.com'], 'customers/getByEmail', 'email=marta%40example.com'],
    'number' => [['reference' => '12001'], 'customers/getByNumber', 'number=12001'],
    'name' => [['name' => 'Marta'], 'customers/getByName', 'name=Marta'],
]);

test('returns an empty list when the provider finds no clients', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'A001', 'message' => 'No data']]], 404),
        Provider::MOLONI => mockResponse([]),
    });

    $results = Client::find(ClientData::from(['name' => 'missing']))->execute();

    expect($results->get())->toBeEmpty();
})->with('providers');

test('fails when vendus answers 404 with an error other than no data', function () {
    mockConfiguration(Provider::VENDUS);

    Http::fake(mockResponse(['errors' => [['code' => 'A002', 'message' => 'Not found']]], 404));

    Client::find(ClientData::from(['name' => 'missing']))->execute();
})->throws(RequestFailedException::class);

test('fails when the provider rejects the search', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'P005', 'message' => 'Allowed values for param status are active, inactive']]], 403),
        Provider::MOLONI => mockResponse([['code' => 'invalid', 'description' => 'Invalid field']]),
    });

    Client::find(ClientData::from(['status' => 'unknown']))->execute();
})->with('providers')->throws(RequestFailedException::class);

test('keeps the unmapped response fields on each listed client', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->client()->files('response_multiple')));

    $client = Client::find($this->filters)->execute()->get()->first();

    match ($provider) {
        Provider::VENDUS => expect($client->getAdditionalData())->toHaveKey('mobile', '919 321 444'),
        Provider::MOLONI => expect($client->getAdditionalData())->toHaveKey('contact_phone', '919 321 444'),
    };
})->with('providers');
