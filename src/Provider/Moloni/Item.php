<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni;

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\ItemSupplierData;
use CsarCrr\InvoicingIntegration\Enums\ItemType;
use CsarCrr\InvoicingIntegration\Enums\StockCategory;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Item as BaseItem;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use Illuminate\Support\Facades\Http;

use function collect;

abstract class Item extends BaseItem
{
    use DetectsNoData;
    use ResolvesItemTax;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function getProduct(array $payload): array
    {
        $response = Http::provider()->post('products/getOne', $payload);

        Http::handleUnwantedFailures($response);

        throw_if($this->hasNoData($response), RequestFailedException::class, 'Item not found.');

        return $response->json();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    protected function toItemData(?int $id, array $item): ItemData
    {
        $tax = $item['taxes'][0] ?? null;
        $itemTax = $tax ? $this->resolveItemTax($tax['tax_id'], $tax['tax']['vat_type'] ?? null) : null;

        return ItemData::make([
            'id' => $id,
            'name' => $item['name'] ?? null,
            'description' => $item['summary'] ?? null,
            'reference' => $item['reference'] ?? null,
            'barcode' => $item['ean'] ?? null,
            'category' => CategoryData::make(['id' => $item['category_id'] ?? null]),
            'unit' => $this->toUnit($item['unit_id'] ?? null),
            'controlStock' => (bool) ($item['has_stock'] ?? true),
            'enabled' => match ($item['visibility_id'] ?? null) {
                1 => true,
                0 => false,
                default => null,
            },
            'type' => match ($item['type'] ?? null) {
                1 => ItemType::Product,
                2 => ItemType::Service,
                3 => ItemType::Other,
                default => null,
            },
            'tax' => $itemTax,
            'taxExemptionReason' => $itemTax === ItemTax::EXEMPT
                ? (((string) ($item['exemption_reason'] ?? '')) ?: null)
                : null,
            'price' => $tax ? $this->toCents((float) $item['price']) + $this->toCents((float) $tax['value']) : null,
            'stock' => array_map(fn (array $warehouse) => [
                'itemId' => $warehouse['product_id'],
                'warehouseId' => $warehouse['warehouse_id'],
                'quantity' => $warehouse['stock'],
            ], $item['warehouses'] ?? []),
            'stockCategory' => StockCategory::tryFrom((string) ($item['at_product_category'] ?? '')),
            'minimumStock' => $item['minimum_stock'] ?? null,
            'suppliers' => $this->toItemSuppliers($item['suppliers'] ?? []),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $suppliers
     * @return array<int, ItemSupplierData>
     */
    protected function toItemSuppliers(array $suppliers): array
    {
        return array_map(fn (array $supplier): ItemSupplierData => ItemSupplierData::make([
            'supplierId' => (int) $supplier['supplier_id'],
            'cost' => isset($supplier['cost_price']) ? $this->toCents((float) $supplier['cost_price']) : null,
            'reference' => ($supplier['reference'] ?? null) ?: null,
        ])->additional(collect($supplier)->except(['supplier_id', 'cost_price', 'reference'])->toArray()), $suppliers);
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    protected function suppliersPayload(): ?array
    {
        return $this->data->suppliers
            ?->map(fn (ItemSupplierData $supplier): array => $this->toSupplierPayload($supplier))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function toSupplierPayload(ItemSupplierData $supplier): array
    {
        return collect([
            'supplier_id' => $supplier->supplierId,
            'cost_price' => is_null($supplier->cost) ? null : $supplier->cost / 100,
            'reference' => $supplier->reference,
        ])->reject(fn (mixed $value): bool => is_null($value))->all();
    }
}
