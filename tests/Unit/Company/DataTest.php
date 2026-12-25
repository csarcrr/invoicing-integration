<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CompanyData;

it('defaults the id, name and vat to null', function () {
    $company = CompanyData::make([]);

    expect($company->id)->toBeNull()
        ->and($company->name)->toBeNull()
        ->and($company->vat)->toBeNull();
});
