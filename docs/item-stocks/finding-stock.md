# Finding Stock Movements

Use `ItemStock::find()` to list stock movements, optionally for one warehouse.

```php
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;

$results = ItemStock::find(StockMovementData::make(['warehouseId' => 3]))->execute();

foreach ($results->get() as $movement) {
    $movement->quantity;
    $movement->date;
    $movement->notes;
    $movement->getAdditionalData();
}
```

`get()` returns a `Collection` of `StockMovementData`. A movement the provider reports with quantity `0` has `quantity` `null`, and the raw value is in the additional data. The result is paginated: use `next()`, `previous()` or `page()`, then `execute()` again.

## Vendus

`GET products/stockmovements`, with `warehouseId` as `store_id`. `qty` maps to `quantity`, `date` and `time` to `date`, and `obs` to `notes`. `warehouseId` on each row is the one you filtered by, so it is `null` without a filter. `id` and `itemId` are `null`.

## Moloni

`productStocks/getAll`, with `warehouseId` as `warehouse_id`, `qty` (20 per page) and `offset`. `product_stock_id` maps to `id`, `product_id` to `itemId` (or `product.product_id` when the row has no `product_id`, and `null` without both), `qty` to `quantity`, `movement_date` to `date`, `warehouse_id` to `warehouseId` and `notes` to `notes`. `getTotalPages()` is `null`.
