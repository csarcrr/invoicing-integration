# Suppliers

A supplier is a person or organization you buy from, stored in the provider.

## Quick example

```php
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

$supplier = Supplier::create(SupplierData::make([
    'name' => 'Fornecedor Norte Lda',
    'vat' => '509999888',
]))->execute()->get();

echo $supplier->id;
```

## Available operations

- [Creating a Supplier](creating-a-supplier.md)
- [Getting a Supplier](getting-a-supplier.md)
- [Finding Suppliers](finding-suppliers.md)
- [Updating a Supplier](updating-a-supplier.md)

## Provider support

| Operation       | Vendus | Moloni | Invoice Express |
| --------------- | ------ | ------ | --------------- |
| Create Supplier | ✅     | ✅     | ❌              |
| Get Supplier    | ✅     | ✅     | ❌              |
| Find Suppliers  | ✅     | ✅     | ❌              |
| Update Supplier | ✅     | ✅     | ❌              |
