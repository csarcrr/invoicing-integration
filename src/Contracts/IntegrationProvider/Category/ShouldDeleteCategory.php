<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category;

use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePayload;

interface ShouldDeleteCategory extends ShouldHavePayload
{
    public function execute(): void;

    public function getUrl(): string;
}
