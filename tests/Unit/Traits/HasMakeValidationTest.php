<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;

it('keeps the additional data of a nested data', function () {
    $client = ClientData::from(['name' => 'Alberto']);
    $client->additional(['rsa_hash' => 'hash']);

    $invoice = InvoiceData::make(['client' => $client]);

    expect($invoice->client->getAdditionalData())->toBe(['rsa_hash' => 'hash']);
});

it('keeps the additional data of each nested collection item', function () {
    $item = ItemData::make(['reference' => 'reference-1']);
    $item->additional(['warehouse_id' => 512790]);

    $invoice = InvoiceData::make(['items' => collect([$item])]);

    expect($invoice->items->first()->getAdditionalData())->toBe(['warehouse_id' => 512790]);
});
