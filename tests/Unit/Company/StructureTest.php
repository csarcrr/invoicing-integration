<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company\ShouldFindCompany;
use CsarCrr\InvoicingIntegration\Facades\Company;

it('is an instance of the correct when finding companies', function () {
    expect(Company::find())->toBeInstanceOf(ShouldFindCompany::class);
})->with('providers');
