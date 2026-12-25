<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldFindItemStock;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldMoveItemStock;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldTransferItemStock;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;

it('is an instance of the move contract', function (Provider $provider) {
    expect(ItemStock::move(StockMovementData::make([])))->toBeInstanceOf(ShouldMoveItemStock::class);
})->with('providers');

it('is an instance of the transfer contract', function (Provider $provider) {
    expect(ItemStock::transfer(StockMovementData::make([])))->toBeInstanceOf(ShouldTransferItemStock::class);
})->with('providers');

it('is an instance of the find contract', function (Provider $provider) {
    expect(ItemStock::find())->toBeInstanceOf(ShouldFindItemStock::class);
})->with('providers');
