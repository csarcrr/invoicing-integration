<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\ShouldExecute;
use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePagination;
use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePayload;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use Illuminate\Support\Collection;

interface ShouldFindSupplier extends ShouldExecute, ShouldHavePagination, ShouldHavePayload
{
    public function search(string $text): static;

    /**
     * @return Collection<int, SupplierData>
     */
    public function get(): Collection;

    public function getUrl(): string;
}
