<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\SupplierData;

it('defaults every supplier field to null', function () {
    $supplier = SupplierData::make([]);

    expect($supplier->id)->toBeNull()
        ->and($supplier->name)->toBeNull()
        ->and($supplier->vat)->toBeNull()
        ->and($supplier->email)->toBeNull()
        ->and($supplier->phone)->toBeNull()
        ->and($supplier->website)->toBeNull()
        ->and($supplier->address)->toBeNull()
        ->and($supplier->city)->toBeNull()
        ->and($supplier->postalCode)->toBeNull()
        ->and($supplier->country)->toBeNull();
});
