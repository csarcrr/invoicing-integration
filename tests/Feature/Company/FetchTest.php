<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Company;
use Illuminate\Support\Facades\Http;

test('maps the fetched company', function (Provider $provider) {
    Http::fake(mockResponse(fixtures()->response()->company()->files('fetch')));

    $company = Company::fetch(CompanyData::make(['id' => 99]))->execute()->get();

    expect($company->id)->toBe(99)
        ->and($company->vat)->toBe('508000000');
})->with('providers');
