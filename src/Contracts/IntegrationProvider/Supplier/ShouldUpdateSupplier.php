<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\ShouldExecute;
use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePayload;
use CsarCrr\InvoicingIntegration\Data\SupplierData;

interface ShouldUpdateSupplier extends ShouldExecute, ShouldHavePayload
{
    public function get(): SupplierData;

    public function getUrl(): string;
}
