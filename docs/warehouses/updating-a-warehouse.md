# Updating a Warehouse

Use `Warehouse::update()` to change a stored warehouse. Only the fields you set are sent.

```php
use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;

$warehouse = Warehouse::update(WarehouseData::make([
    'id' => 3,
    'name' => 'Armazém Norte',
    'phone' => '220123456',
    'email' => 'armazem@empresa.pt',
]))->execute()->get();
```

Without an `id`, `InvalidArgumentException` (`Warehouse ID is required.`) is thrown before any request. The fields map as in [Creating a Warehouse](creating-a-warehouse.md).

- **Vendus:** `PATCH stores/{id}`. The returned warehouse is the response merged over the fields you set.
- **Moloni:** `warehouses/update` with `warehouse_id`. Set `code` with `->additional(['code' => ...])`. The returned warehouse is the one you passed. A response whose `valid` is not `1` throws `RequestFailedException`.

> [!NOTE]
> Moloni documents required fields on `warehouses/update`. When one is missing, its error reaches you.
