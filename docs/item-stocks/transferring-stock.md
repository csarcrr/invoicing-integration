# Transferring Stock

Use `ItemStock::transfer()` to move units of an item from one warehouse to another.

```php
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;

ItemStock::transfer(StockMovementData::make([
    'itemId' => 1542,
    'quantity' => 5,
    'warehouseId' => 3,
    'destinationWarehouseId' => 4,
    'notes' => 'Restock the shop',
]))->execute();
```

`quantity` moves from `warehouseId` to `destinationWarehouseId`. `execute()` throws `InvalidArgumentException` without `itemId` or `quantity`. No movement ID is returned.

| `StockMovementData`      | Vendus                        | Moloni              |
| ------------------------ | ----------------------------- | ------------------- |
| `itemId`                 | `product_id`                  | `product_id`        |
| `quantity`               | `amount`, with `type` `transfer` | `qty`            |
| `warehouseId`            | `store_id`                    | `from_warehouse_id` |
| `destinationWarehouseId` | `store_id_target`             | `to_warehouse_id`   |
| `date`                   | part of `obs`                 | `movement_date`     |
| `notes`                  | part of `obs`                 | `notes`             |

- **Vendus:** `POST products/stocks`.
- **Moloni:** `productStocks/moveToWarehouse`. `movement_date` is the current time when `date` is not set. A response whose `valid` is not `1` throws `RequestFailedException`.
