<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Company;

use CsarCrr\InvoicingIntegration\Contracts\ShouldExecute;
use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePayload;
use CsarCrr\InvoicingIntegration\Data\CompanyData;

interface ShouldFetchCompany extends ShouldExecute, ShouldHavePayload
{
    public function get(): CompanyData;

    public function getUrl(): string;
}
