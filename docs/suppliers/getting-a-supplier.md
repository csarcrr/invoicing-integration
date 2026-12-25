# Getting a Supplier

Use `Supplier::fetch()` to read one supplier by its provider ID.

```php
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

$supplier = Supplier::fetch(SupplierData::make(['id' => 123]))->execute()->get();

$supplier->name;
$supplier->vat;
$supplier->getAdditionalData(); // the other fields the provider returns
```

Without an `id`, `InvalidArgumentException` (`Supplier ID is required.`) is thrown before any request.

- **Vendus:** `GET suppliers/{id}`.
- **Moloni:** `suppliers/getOne` with `supplier_id`. An empty response throws `RequestFailedException` with `Supplier not found.`
