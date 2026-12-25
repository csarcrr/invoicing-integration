<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup;

use CsarCrr\InvoicingIntegration\Contracts\ShouldExecute;
use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePayload;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;

interface ShouldCreatePriceGroup extends ShouldExecute, ShouldHavePayload
{
    public function get(): PriceGroupData;

    public function getUrl(): string;
}
