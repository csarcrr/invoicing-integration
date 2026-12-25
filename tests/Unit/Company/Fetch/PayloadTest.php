<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Company;

it('builds the company fetch request', function (Provider $provider) {
    $operation = Company::fetch(CompanyData::make(['id' => 7]));

    expect($operation->getUrl())->toBe(match ($provider) {
        Provider::VENDUS => 'account/7',
        Provider::MOLONI => 'companies/getOne',
    })->and($operation->getPayload()->toArray())->toBe(match ($provider) {
        Provider::VENDUS => [],
        Provider::MOLONI => ['company_id' => 7],
    });
})->with('providers');
