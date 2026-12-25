<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Facades\Invoice;
use Illuminate\Support\Facades\Http;

test('an invoice get request maps the provider response onto InvoiceData', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch')));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    expect($invoice->id)->toBe(123456)
        ->and($invoice->sequence)->toBe(match ($provider) {
            Provider::VENDUS => 'FR 01P2026/12',
            Provider::MOLONI => 'FR A/12',
        })
        ->and($invoice->total)->toBe(3000)
        ->and($invoice->totalNet)->toBe(2439)
        ->and($invoice->type)->toBe(InvoiceType::InvoiceReceipt);

    Http::assertSentCount(1);
})->with('providers');

test('maps the provider atcud', function () {
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch')));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    expect($invoice->atcud)->toBe('JFD5B7DW-12');
})->with('providers');

test('an empty provider atcud is null', function () {
    Http::fake(mockResponse([...fixtures()->response()->invoice()->files('fetch'), 'atcud' => '']));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    expect($invoice->atcud)->toBeNull();
})->with('providers');

test('supported properties are not filled in additional data', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch')));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    match ($provider) {
        Provider::VENDUS => expect($invoice->getAdditionalData())
            ->not->toHaveKey('number')
            ->not->toHaveKey('amount_gross')
            ->not->toHaveKey('amount_net')
            ->not->toHaveKey('atcud'),
        Provider::MOLONI => expect($invoice->getAdditionalData())
            ->not->toHaveKey('number')
            ->not->toHaveKey('document_id')
            ->not->toHaveKey('net_value')
            ->not->toHaveKey('taxes_value')
            ->not->toHaveKey('products')
            ->not->toHaveKey('atcud'),
    };
})->with('providers');

test('maps the document fields', function (Provider $provider) {
    fakeProviderPaymentMethods($provider);
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch_full')));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    expect($invoice->date?->toDateString())->toBe('2026-11-10')
        ->and($invoice->notes)->toBe('Thank you')
        ->and($invoice->reference)->toBe('ORDER-1')
        ->and($invoice->documentSeriesId)->toBe(8003)
        ->and($invoice->percentageDiscount)->toBe(2.5)
        ->and($invoice->amountDiscount)->toBe(150);
})->with('providers');

test('maps the document lines', function (Provider $provider) {
    fakeProviderPaymentMethods($provider);
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch_full')));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();
    $item = $invoice->items->first();

    expect($invoice->items)->toHaveCount(1)
        ->and($item->id)->toBe(243055047)
        ->and($item->name)->toBe('Batata')
        ->and($item->reference)->toBe('reference-1')
        ->and($item->note)->toBe('Fresh')
        ->and($item->quantity)->toBe(2)
        ->and($item->price)->toBe(3000)
        ->and($item->tax)->toBe(ItemTax::NORMAL)
        ->and($item->percentageDiscount)->toBe(10)
        ->and($item->getAdditionalData())->toHaveKey(match ($provider) {
            Provider::VENDUS => 'amounts',
            Provider::MOLONI => 'document_product_id',
        });
})->with('providers');

test('maps the document payments', function (Provider $provider) {
    fakeProviderPaymentMethods($provider);
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch_full')));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();
    $payment = $invoice->payments->first();

    expect($invoice->payments)->toHaveCount(1)
        ->and($payment->method)->toBe(PaymentMethod::MONEY)
        ->and($payment->amount)->toBe(3000)
        ->and($payment->getAdditionalData())->toHaveKey(match ($provider) {
            Provider::VENDUS => 'title',
            Provider::MOLONI => 'payment_method_name',
        });
})->with('providers');

test('maps the document client', function (Provider $provider) {
    fakeProviderPaymentMethods($provider);
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch_full')));

    $client = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get()->client;

    expect($client->id)->toBe('12001')
        ->and($client->name)->toBe('John Doe')
        ->and($client->vat)->toBe('123456789')
        ->and($client->address)->toBe('Rua das Flores 125')
        ->and($client->city)->toBe('Porto')
        ->and($client->postalCode)->toBe('4410-000')
        ->and($client->reference)->toBe('C001')
        ->and($client->getAdditionalData())->toHaveKey(match ($provider) {
            Provider::VENDUS => 'country_name',
            Provider::MOLONI => 'entity_country',
        });
})->with('providers');

test('maps the document transport', function (Provider $provider) {
    fakeProviderPaymentMethods($provider);
    Http::fake(mockResponse(fixtures()->response()->invoice()->files('fetch_full')));

    $transport = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get()->transport;

    expect($transport->vehicleLicensePlate)->toBe('00-AA-00')
        ->and($transport->origin->address)->toBe('Rua das Flores 125')
        ->and($transport->origin->city)->toBe('Porto')
        ->and($transport->origin->postalCode)->toBe('4410-000')
        ->and($transport->origin->dateTime?->toDateTimeString())->toBe('2026-11-10 10:15:00')
        ->and($transport->destination->address)->toBe('Avenida da Liberdade, 10')
        ->and($transport->destination->city)->toBe('Lisboa')
        ->and($transport->destination->postalCode)->toBe('1250-096');
})->with('providers');

test('an unknown document type is null', function (Provider $provider) {
    $fixture = fixtures()->response()->invoice()->files('fetch');

    Http::fake(mockResponse(match ($provider) {
        Provider::VENDUS => [...$fixture, 'type' => 'XX'],
        Provider::MOLONI => [...$fixture, 'document_type' => ['saft_code' => 'XX']],
    }));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    expect($invoice->type)->toBeNull();
})->with('providers');

it('fails when the provider has no invoice with the id', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'A001', 'message' => 'No data']]], 404),
        Provider::MOLONI => mockResponse([]),
    });

    Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute();
})->with('providers')->throws(RequestFailedException::class);

test('maps the document multibanco reference', function (Provider $provider) {
    if ($provider === Provider::MOLONI) {
        $this->markTestSkipped('Moloni only returns the reference when the document is created.');
    }

    Http::fake(mockResponse([
        ...fixtures()->response()->invoice()->files('fetch'),
        'multibanco' => ['entity' => '10022', 'reference' => '222333444', 'amount' => '30.00'],
    ]));

    $invoice = Invoice::fetch(InvoiceData::from(['id' => 123456]))->execute()->get();

    expect($invoice->multibancoReference->entity)->toBe('10022')
        ->and($invoice->multibancoReference->reference)->toBe('222333444')
        ->and($invoice->multibancoReference->amount)->toBe(3000);
})->with('providers');
