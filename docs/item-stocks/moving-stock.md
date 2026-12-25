# Moving Stock

Use `ItemStock::move()` to add or remove stock of an item.

## Example

```php
use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\StockMovementData;
use CsarCrr\InvoicingIntegration\Facades\ItemStock;

$movement = StockMovementData::make([
    'itemId' => 1542,
    'quantity' => -5,
    'date' => Carbon::now(),
    'warehouseId' => 3,
    'notes' => 'Broken units',
]);

$move = ItemStock::move($movement)->execute();

$move->get()->id; // provider-assigned movement ID
```

## Available fields

| Field         | Type              | Default | Description                                                   |
| ------------- | ----------------- | ------- | ------------------------------------------------------------- |
| `itemId`   | `?int`            | `null`  | Required. ID of the item to move                           |
| `quantity`    | `null\|int\|float` | `null`  | Required. Units to add (positive) or remove (negative)        |
| `date`        | `?Carbon`         | `null`  | Movement date and time; the current time when `null`          |
| `warehouseId` | `?int`            | `null`  | Warehouse of the movement; the account's default when `null` |
| `notes`       | `?string`         | `null`  | Notes for the movement                                        |
| `id`          | `?int`            | `null`  | Provider-assigned movement ID, filled after the move          |

- `StockMovementData::make()` throws `UnsupportedQuantityException` when `quantity` is `0`.
- `getPayload()` and `execute()` throw `InvalidArgumentException` (`Item ID is required.` or `Quantity is required.`) when `itemId` or `quantity` is missing.

## Moloni

The movement is sent to `productStocks/insert`:

| `StockMovementData` | Moloni field                             |
| ---------------------- | ---------------------------------------- |
| `itemId`            | `product_id`                             |
| `quantity`             | `qty`                                    |
| `date`                 | `movement_date` (`Y-m-d H:i:s`)          |
| `warehouseId`          | `warehouse_id` (only sent when set)      |
| `notes`                | `notes` (only sent when set)             |

A response whose `valid` is not `1` throws `RequestFailedException` with the `message` from Moloni, or with the full reply when there is no `message`.

The returned `product_stock_id` is set as `id`. To read the stock after the movement, use `Item::fetch()`. See [Getting an Item](../items/getting-an-item.md#stock).

## Vendus

The movement is sent to `products/stocks`:

| `StockMovementData` | Vendus field                                                        |
| ------------------- | ------------------------------------------------------------------------- |
| `itemId`            | `product_id`                                                              |
| `quantity`          | `type` (`add` when positive, `remove` when negative) and `amount` (absolute value) |
| `warehouseId`       | `store_id` (only sent when set)                                           |
| `date` and `notes`  | `obs` (only sent when either is set)                                      |

- `obs` is `Y-m-d H:i:s - notes` when both are set, otherwise whichever one is set. The date is not defaulted to the current time.
- Without `warehouseId`, Vendus chooses the store; its API docs do not say which one.
- Vendus returns no movement ID, so `id` stays `null`.
- Decimal quantities, such as `2.5` for an item sold by the kg, are accepted. Vendus stores stock with 2 decimals, so `0.125` is stored as `0.13`.
- The `reset` operation type is not supported. To move stock between warehouses, see [Transferring Stock](transferring-stock.md).

## Error handling

```php
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;

try {
    $move = ItemStock::move($movement)->execute();
} catch (RequestFailedException $e) {
    Log::error('Stock movement failed', ['message' => $e->getMessage()]);
}
```

For a full list of exceptions, see [Handling Errors](../handling-errors.md).
