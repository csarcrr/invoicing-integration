<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Item;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Item\ShouldCreateItem;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\ItemStockData;
use CsarCrr\InvoicingIntegration\Enums\ItemType;
use CsarCrr\InvoicingIntegration\Enums\Property;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Vendus\CouldNotGetUnitIdException;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Item;
use CsarCrr\InvoicingIntegration\Traits\HasConfig;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

/**
 * Handles item creation against the Vendus API.
 */
class Create extends Item implements ShouldCreateItem
{
    use HasConfig;

    /**
     * @var Collection<string, mixed>
     */
    protected Collection $payload;

    public function __construct(protected ?ItemData $item)
    {
        $this->data = $item;
        $this->payload = collect();
        $this->supportedProperties = Provider::VENDUS->supportedProperties(Property::Item);
    }

    public function get(): ItemData
    {
        return $this->data;
    }

    /**
     * Sends the create request to the Vendus products endpoint.
     *
     * @throws CouldNotGetUnitIdException
     */
    public function execute(): static
    {
        $response = Http::provider()->post('products', $this->getPayload());

        Http::handleUnwantedFailures($response);

        $data = $response->json();

        $this->data = $this->toItemData($data['id'], $data);
        $this->fillAdditionalProperties($data);

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     *
     * @throws CouldNotGetUnitIdException
     */
    public function getPayload(): Collection
    {
        $this->buildTitle();
        $this->buildReference();
        $this->buildPrice();
        $this->buildSupplyPrice();
        $this->buildSupplierCode();
        $this->buildDescription();
        $this->buildType();
        $this->buildTax();
        $this->buildTaxExemptionReason();
        $this->buildBarcode();
        $this->buildCategory();
        $this->buildControlStock();
        $this->buildStockCategory();
        $this->buildOpeningStock();
        $this->buildEnabled();
        $this->buildUnit();

        return $this->payload;
    }

    protected function buildTitle(): void
    {
        $this->payload->put('title', $this->data->name);
    }

    protected function buildReference(): void
    {
        if (! $this->data->reference) {
            return;
        }

        $this->payload->put('reference', $this->data->reference);
    }

    protected function buildPrice(): void
    {
        if (! $this->data->price) {
            return;
        }

        $this->payload->put('prices', ['gross' => $this->data->price / 100]);
    }

    protected function buildSupplyPrice(): void
    {
        $supplyPrice = $this->supplyPrice();

        if (is_null($supplyPrice)) {
            return;
        }

        $this->payload->put('prices', [...$this->payload->get('prices', []), 'supply' => $supplyPrice]);
    }

    protected function buildSupplierCode(): void
    {
        $supplierCode = $this->itemSupplier()?->reference;

        if (is_null($supplierCode)) {
            return;
        }

        $this->payload->put('supplier_code', $supplierCode);
    }

    protected function buildDescription(): void
    {
        if (! $this->data->description) {
            return;
        }

        $this->payload->put('description', $this->data->description);
    }

    protected function buildType(): void
    {
        $this->payload->put('type_id', ($this->data->type ?? ItemType::Product)->vendus());
    }

    protected function buildTax(): void
    {
        if (! $this->data->tax) {
            return;
        }

        $this->payload->put('tax', ['id' => $this->data->tax->vendus()]);
    }

    protected function buildTaxExemptionReason(): void
    {
        if (! $this->data->taxExemptionReason) {
            return;
        }

        $tax = [...$this->payload->get('tax', []), 'exemption' => $this->data->taxExemptionReason];

        if ($this->data->taxExemptionLaw) {
            $tax['exemption_law'] = $this->data->taxExemptionLaw;
        }

        $this->payload->put('tax', $tax);
    }

    protected function buildBarcode(): void
    {
        if (! $this->data->barcode) {
            return;
        }

        $this->payload->put('barcode', $this->data->barcode);
    }

    protected function buildCategory(): void
    {
        if (! $this->data->category || ! $this->data->category->id) {
            return;
        }

        $this->payload->put('category_id', (int) $this->data->category->id);
    }

    protected function buildControlStock(): void
    {
        $this->payload->put('stock', ['control' => ($this->data->controlStock ?? true) ? '1' : '0']);
    }

    protected function buildStockCategory(): void
    {
        if (! $this->data->stockCategory) {
            return;
        }

        $this->payload->put('stock', [...$this->payload->get('stock', []), 'type' => $this->data->stockCategory->value]);
    }

    protected function buildOpeningStock(): void
    {
        if (! $this->data->stock || $this->data->stock->isEmpty()) {
            return;
        }

        $stores = $this->data->stock->map(fn (ItemStockData $stock): array => $this->toStorePayload($stock))->values()->all();

        $this->payload->put('stock', [...$this->payload->get('stock', []), 'stores' => $stores]);
    }

    /**
     * @return array<string, int|float>
     */
    protected function toStorePayload(ItemStockData $stock): array
    {
        $store = ['id' => $stock->warehouseId, 'stock' => $stock->quantity];

        if (is_null($this->data->minimumStock)) {
            return $store;
        }

        return [...$store, 'stock_alert' => $this->data->minimumStock];
    }

    protected function buildEnabled(): void
    {
        $this->payload->put('status', ($this->data->enabled ?? true) ? 'on' : 'off');
    }

    /**
     * @throws CouldNotGetUnitIdException
     */
    protected function buildUnit(): void
    {
        if (! $this->data->unit) {
            return;
        }

        $unitId = $this->getConfig()->get('units')[$this->data->unit->getUnitKey()] ?? throw new CouldNotGetUnitIdException;

        $this->payload->put('unit_id', $unitId);
    }
}
