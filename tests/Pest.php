<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Facades\ProviderConfiguration;
use CsarCrr\InvoicingIntegration\Tests\Fixtures\Fixtures;
use CsarCrr\InvoicingIntegration\Tests\TestCase;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

define('FIXTURES_PATH', __DIR__.'/Fixtures/');

function fixtures(): Fixtures
{
    return Fixtures::build(ProviderConfiguration::getProvider());
}

dataset('providers', [
    'vendus' => fn () => vendusProvider(),
    'moloni' => fn () => moloniProvider(),
]);

function vendusProvider(): Provider
{
    mockConfiguration(Provider::VENDUS);

    return ProviderConfiguration::getProvider();
}

function moloniProvider(): Provider
{
    mockConfiguration(Provider::MOLONI);

    return ProviderConfiguration::getProvider();
}

uses(TestCase::class)->in('Unit', 'Feature');
uses()->beforeEach(fn () => fakeMoloniLookups())->in('Feature');

uses()->group('ClientTestingGroup')->in('Unit/Client', 'Feature/Client');
uses()->group('CompanyTestingGroup')->in('Unit/Company', 'Feature/Company');
uses()->group('DueDateTestingGroup')->in('Unit/DueDate', 'Feature/DueDate');
uses()->group('InvoiceTestingGroup')->in('Unit/Invoice', 'Feature/Invoice');
uses()->group('ItemTestingGroup')->in('Unit/Item', 'Feature/Item');
uses()->group('PaymentMethodTestingGroup')->in('Unit/PaymentMethod', 'Feature/PaymentMethod');
uses()->group('TaxTestingGroup')->in('Unit/Tax', 'Feature/Tax');
uses()->group('UnitTestingGroup')->in('Unit/Unit', 'Feature/Unit');
uses()->group('SetupTestingGroup')->in('Feature/Setup');
uses()->group('ItemStockTestingGroup')->in('Unit/ItemStock', 'Feature/ItemStock');
uses()->group('SupplierTestingGroup')->in('Unit/Supplier', 'Feature/Supplier');
uses()->group('PriceGroupTestingGroup')->in('Unit/PriceGroup', 'Feature/PriceGroup');
uses()->group('UserTestingGroup')->in('Unit/User', 'Feature/User');
uses()->group('SalesmanTestingGroup')->in('Unit/Salesman', 'Feature/Salesman');
uses()->group('ProviderTestingGroup')->in('Unit/Providers', 'Feature/HttpRequestTest.php', 'Feature/Providers/RequestAuthenticationTest.php', 'Feature/Providers/Moloni/AuthenticationTest.php', 'Feature/Providers/Moloni/RequestTest.php');
uses()->group('TraitTestingGroup')->in('Unit/Traits');
uses()->group('ArchTestingGroup')->in('Arch');

function mockConfiguration(Provider $provider): void
{
    if ($provider === Provider::MOLONI) {
        config()->set('invoicing-integration.provider', $provider->value);
        config()->set('invoicing-integration.providers.'.$provider->value, [
            'developer_id' => 'test-developer-id',
            'client_secret' => 'test-client-secret',
            'username' => 'test-username',
            'password' => 'test-password',
            'company_id' => 123456,
            'no_vat_client_id' => 999999,
            'units' => [
                'kg' => 19999,
                'unit' => 29999,
            ],
            'taxes' => [
                ItemTax::NORMAL->value => ['id' => 1, 'rate' => 23],
                ItemTax::INTERMEDIATE->value => ['id' => 2, 'rate' => 13],
                ItemTax::REDUCED->value => ['id' => 3, 'rate' => 6],
                ItemTax::OTHER->value => ['id' => 4, 'rate' => 0],
                ItemTax::EXEMPT->value => ['id' => 5, 'rate' => 0],
            ],
        ]);

        Cache::put('invoicing_integration_moloni_access_token', [
            'access_token' => 'fresh-access-token',
        ]);
    }

    if ($provider === Provider::VENDUS) {
        config()->set('invoicing-integration.provider', $provider->value);
        config()->set('invoicing-integration.providers.'.$provider->value, [
            'key' => 'test-api-key',
            'mode' => 'normal',
            'payments' => [
                PaymentMethod::CREDIT_CARD->value => 1999,
                PaymentMethod::MONEY->value => 2999,
                PaymentMethod::MB->value => 3999,
                PaymentMethod::MONEY_TRANSFER->value => 4999,
                PaymentMethod::CURRENT_ACCOUNT->value => 5999,
            ],
            'units' => [
                'kg' => 19999,
                'unit' => 29999,
            ],
        ]);
    }
}

function fakeMoloniLookups(): void
{
    Http::fake([
        'api.moloni.pt/v1/grant/*' => mockResponse([
            'access_token' => 'fresh-access-token',
            'expires_in' => 3600,
            'token_type' => 'bearer',
            'scope' => null,
            'refresh_token' => 'test-refresh-token',
        ]),
        '*documentSets/getAll*' => mockResponse(Fixtures::build(Provider::MOLONI)->response()->documentSeries()->files('response_multiple')),
        '*countries/getAll*' => mockResponse(Fixtures::build(Provider::MOLONI)->response()->country()->files('response_multiple')),
        '*languages/getAll*' => mockResponse(Fixtures::build(Provider::MOLONI)->response()->language()->files('response_multiple')),
    ]);
}

function fakeProviderPaymentMethods(Provider $provider): void
{
    if ($provider !== Provider::MOLONI) {
        return;
    }

    Http::fake([
        '*paymentMethods/getAll*' => mockResponse(fixtures()->response()->paymentMethod()->files('response_multiple')),
    ]);
}

function fakeProviderClientByVat(Provider $provider, array $clients): void
{
    if ($provider !== Provider::MOLONI) {
        return;
    }

    Http::fake([
        '*customers/getByVat*' => mockResponse($clients),
    ]);
}

function fakeProviderDueDates(Provider $provider): void
{
    if ($provider !== Provider::MOLONI) {
        return;
    }

    Http::fake([
        '*maturityDates/getAll*' => mockResponse(fixtures()->response()->dueDate()->files('response_multiple')),
    ]);
}

function fakeItemUpdate(Provider $provider, string $currentFixture = 'fetch'): void
{
    $update = mockResponse(fixtures()->response()->item()->files('update'));

    if ($provider === Provider::VENDUS) {
        Http::fake($update);

        return;
    }

    Http::fakeSequence()
        ->pushResponse(mockResponse(fixtures()->response()->item()->files($currentFixture)))
        ->pushResponse($update);
}

function fakeItemCreate(Provider $provider, array $changes = []): void
{
    if ($provider === Provider::VENDUS) {
        Http::fake(mockResponse([...fixtures()->response()->item()->files('create'), ...$changes]));

        return;
    }

    Http::fakeSequence()
        ->pushResponse(mockResponse(fixtures()->response()->item()->files('create')))
        ->pushResponse(mockResponse([...fixtures()->response()->item()->files('fetch'), ...$changes]));
}

function mockResponse(
    $jsonFixture,
    $status = 200,
    $headers = [],
): PromiseInterface {
    return Http::response($jsonFixture, $status, $headers);
}
