<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFetchCompany;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFindCompany;
use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Company;

it('is an instance of the correct when finding companies', function () {
    expect(Company::find())->toBeInstanceOf(ShouldFindCompany::class);
})->with('providers');

it('is an instance of the correct when fetching a company', function (Provider $provider) {
    expect(Company::fetch(CompanyData::make(['id' => 1])))->toBeInstanceOf(ShouldFetchCompany::class);
})->with('providers');
