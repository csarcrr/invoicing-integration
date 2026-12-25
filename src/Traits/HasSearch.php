<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Traits;

trait HasSearch
{
    protected ?string $search = null;

    public function search(string $text): static
    {
        $this->search = $text;

        return $this;
    }
}
