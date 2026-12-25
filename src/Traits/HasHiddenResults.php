<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Traits;

trait HasHiddenResults
{
    protected bool $includesHidden = false;

    public function withHidden(): static
    {
        $this->includesHidden = true;

        return $this;
    }
}
