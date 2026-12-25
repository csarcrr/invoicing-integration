<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\ItemStockData;
use CsarCrr\InvoicingIntegration\Data\ItemSupplierData;
use CsarCrr\InvoicingIntegration\Enums\StockCategory;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Provider\Item as BaseItem;

abstract class Item extends BaseItem
{
    use ParsesItemType;
    use WrapsSingleEntries;

    /**
     * @param  array<string, mixed>  $item
     */
    protected function toItemData(?int $id, array $item): ItemData
    {
        $tax = ItemTax::tryFrom($item['tax']['id'] ?? '');
        $exemptionReason = $tax === ItemTax::EXEMPT
            ? (($item['tax']['exemption'] ?? '') ?: null)
            : null;

        return ItemData::make([
            'id' => $id,
            'name' => $item['title'] ?? null,
            'description' => $item['description'] ?? null,
            'reference' => $item['reference'] ?? null,
            'barcode' => $item['barcode'] ?? null,
            'category' => CategoryData::make(['id' => isset($item['category_id']) ? (int) $item['category_id'] : null]),
            'unit' => $this->toUnit($item['unit_id'] ?? null),
            'controlStock' => (bool) ($item['stock']['control'] ?? true),
            'enabled' => $this->toEnabled($item['status'] ?? null),
            'type' => $this->toItemType($item['type_id'] ?? null),
            'tax' => $tax,
            'taxExemptionReason' => $exemptionReason,
            'taxExemptionLaw' => $exemptionReason ? (($item['tax']['exemption_law'] ?? '') ?: null) : null,
            'price' => isset($item['prices']['gross']) ? $this->toCents((float) $item['prices']['gross']) : null,
            'stock' => $this->toItemStocks($id, $item['stock']['stores'] ?? []),
            'stockCategory' => StockCategory::tryFrom($item['stock']['type'] ?? ''),
            'suppliers' => $this->toItemSuppliers($item),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $stores
     * @return array<int, ItemStockData>
     */
    protected function toItemStocks(?int $itemId, array $stores): array
    {
        $entries = $this->toEntries($stores);

        return array_map(fn (array $store): ItemStockData => ItemStockData::make([
            'itemId' => $itemId,
            'warehouseId' => $store['store_id'],
            'quantity' => $store['stock'],
        ])->additional(collect($store)->except(['store_id', 'stock'])->toArray()), $entries);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<int, ItemSupplierData>
     */
    protected function toItemSuppliers(array $item): array
    {
        $supplierCode = ($item['supplier_code'] ?? null) ?: null;
        $cost = $this->toCents((float) ($item['prices']['supply'] ?? 0)) ?: null;

        if (is_null($supplierCode) && is_null($cost)) {
            return [];
        }

        return [ItemSupplierData::make(['cost' => $cost, 'reference' => $supplierCode])];
    }

    protected function itemSupplier(): ?ItemSupplierData
    {
        return $this->data->suppliers?->first();
    }

    protected function supplyPrice(): ?float
    {
        $cost = $this->itemSupplier()?->cost;

        return is_null($cost) ? null : (float) ($cost / 100);
    }

    protected function toEnabled(?string $status): ?bool
    {
        return match ($status) {
            'on' => true,
            'off' => false,
            default => null,
        };
    }
}
