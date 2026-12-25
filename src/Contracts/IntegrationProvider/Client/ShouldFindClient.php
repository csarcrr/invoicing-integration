<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Client;

use CsarCrr\InvoicingIntegration\Contracts\ShouldExecute;
use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePagination;
use CsarCrr\InvoicingIntegration\Contracts\ShouldHavePayload;
use Illuminate\Support\Collection;

interface ShouldFindClient extends ShouldExecute, ShouldHavePagination, ShouldHavePayload
{
    public function search(string $text): static;

    /**
     * @return Collection<int, mixed>
     */
    public function get(): Collection;
}
