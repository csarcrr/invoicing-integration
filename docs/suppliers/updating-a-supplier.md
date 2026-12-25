# Updating a Supplier

Use `Supplier::update()` to change a stored supplier. Only the fields you set are sent.

```php
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

$supplier = Supplier::update(SupplierData::make([
    'id' => 123,
    'email' => 'novo@fornecedornorte.pt',
]))->execute()->get();
```

Without an `id`, `InvalidArgumentException` (`Supplier ID is required.`) is thrown before any request. The fields map as in [Creating a Supplier](creating-a-supplier.md), additional keys included.

- **Vendus:** `PATCH suppliers/{id}`. The returned supplier is mapped from the response.
- **Moloni:** `suppliers/update` with `supplier_id`. The returned supplier is the one you passed. A response whose `valid` is not `1` throws `RequestFailedException`.

> [!NOTE]
> Moloni documents required fields on `suppliers/update`. When one is missing, its error reaches you.
