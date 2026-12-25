<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Salesman\ShouldFindSalesman;
use CsarCrr\InvoicingIntegration\Facades\Salesman;

it('returns the salesman find contract', function () {
    expect(Salesman::find())->toBeInstanceOf(ShouldFindSalesman::class);
})->with('providers');
