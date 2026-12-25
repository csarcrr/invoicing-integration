<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Company;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(fn () => mockConfiguration(Provider::MOLONI));

test('sends the requested company id only when fetching a company', function () {
    Http::fake([
        '*companies/getOne*' => mockResponse(fixtures()->response()->company()->files('fetch')),
        '*companies/getAll*' => mockResponse(fixtures()->response()->company()->files('response_multiple')),
    ]);

    Company::fetch(CompanyData::make(['id' => 99]))->execute();
    Company::find()->execute();

    Http::assertSent(fn (Request $request) => Str::contains($request->url(), 'companies/getOne')
        && Str::contains($request->body(), 'company_id=99'));
    Http::assertSent(fn (Request $request) => Str::contains($request->url(), 'companies/getAll')
        && Str::contains($request->body(), 'company_id=123456'));
});
