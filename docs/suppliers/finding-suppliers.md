# Finding Suppliers

Use `Supplier::find()` to list the suppliers stored in the provider.

```php
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

$all = Supplier::find()->execute()->get();

$byVat = Supplier::find(SupplierData::make(['vat' => '509999888']))->execute()->get();

$byText = Supplier::find()->search('Norte')->execute()->get();
```

`get()` returns a `Collection` of `SupplierData`. Unmapped response fields are in `getAdditionalData()`.

## Pagination

`next()`, `previous()` and `page()` move between pages; call `execute()` again afterwards. `getTotalPages()` is `null` on Moloni: keep calling `next()` until a page comes back empty.

## Vendus

The request is sent to `GET suppliers`. `search()` is sent as `q`, `vat` as `fiscal_id` and `name` as `name`. All that are set are sent together, with `page`. When nothing matches, the list is empty.

## Moloni

Moloni searches by one filter per request. The package sends the first one set, in this order:

| Filter                  | Endpoint                |
| ----------------------- | ----------------------- |
| `search()`              | `suppliers/getBySearch` |
| `vat`                   | `suppliers/getByVat`    |
| `name`                  | `suppliers/getByName`   |
| additional `number`     | `suppliers/getByNumber` |
| none                    | `suppliers/getAll`      |

The package sends `qty` (20 per page) and `offset`.
