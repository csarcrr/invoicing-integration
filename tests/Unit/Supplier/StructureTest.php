<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldCreateSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFetchSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldFindSupplier;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldUpdateSupplier;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

it('returns the supplier operation contracts', function (Provider $provider) {
    $supplier = SupplierData::make(['id' => 1]);

    expect(Supplier::create($supplier))->toBeInstanceOf(ShouldCreateSupplier::class)
        ->and(Supplier::fetch($supplier))->toBeInstanceOf(ShouldFetchSupplier::class)
        ->and(Supplier::find())->toBeInstanceOf(ShouldFindSupplier::class)
        ->and(Supplier::update($supplier))->toBeInstanceOf(ShouldUpdateSupplier::class);
})->with('providers');
