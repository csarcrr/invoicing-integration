<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Company;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

test('maps the provider response onto a list of CompanyData', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->company()->files('response_multiple')));

    $list = Company::find()->execute()->get();

    expect($list->pluck('id')->toArray())->toBe(match ($provider) {
        Provider::VENDUS => [5],
        Provider::MOLONI => [5, 405823],
    })
        ->and($list->first())->toBeInstanceOf(CompanyData::class)
        ->and($list->first()->name)->toBe('Empresa Demonstração')
        ->and($list->first()->vat)->toBe('508252252');
})->with('providers');

test('keeps the extra response fields as additional data', function (Provider $provider) {
    if ($provider === Provider::MOLONI) {
        $this->markTestSkipped('The Moloni company rows are not kept as additional data.');
    }

    Http::fake(mockResponse(fixtures()->response()->company()->files('response_multiple')));

    $company = Company::find()->execute()->get()->first();

    expect($company->getAdditionalData())->toMatchArray(['city' => 'Lisboa', 'tax_id' => 'NOR'])
        ->not->toHaveKeys(['id', 'company', 'fiscal_id']);
})->with('providers');

test('sends the request to the companies endpoint', function (Provider $provider) {
    Http::fake(mockResponse([]));

    Company::find()->execute();

    Http::assertSent(fn (Request $request) => match ($provider) {
        Provider::VENDUS => $request->method() === 'GET' && Str::endsWith($request->url(), '/account'),
        Provider::MOLONI => Str::contains($request->url(), 'companies/getAll'),
    });
})->with('providers');

test('returns an empty list when the provider has no companies', function (Provider $provider) {
    Http::fake(match ($provider) {
        Provider::VENDUS => mockResponse(['errors' => [['code' => 'A001', 'message' => 'No data']]], 404),
        Provider::MOLONI => mockResponse([]),
    });

    expect(Company::find()->execute()->get())->toBeEmpty();
})->with('providers');
