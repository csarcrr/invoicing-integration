<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\ItemStock;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\ItemStock\ShouldTransferItemStock;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class Transfer extends Move implements ShouldTransferItemStock
{
    public function getUrl(): string
    {
        return 'products/stocks';
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        parent::getPayload();

        $this->buildOptional('store_id_target', $this->movement->destinationWarehouseId);

        return $this->payload;
    }

    protected function buildQuantity(): void
    {
        throw_if(is_null($this->movement->quantity), InvalidArgumentException::class, 'Quantity is required.');

        $this->payload->put('type', 'transfer');
        $this->payload->put('amount', $this->movement->quantity);
    }
}
