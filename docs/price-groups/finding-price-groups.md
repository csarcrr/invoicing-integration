# Finding Price Groups

```php
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;

$results = PriceGroup::find()->execute();

foreach ($results->get() as $priceGroup) {
    $priceGroup->id;
    $priceGroup->name;
}
```

`PriceGroup::find()` takes no filters. It is paginated: use `next()`, `previous()` or `page()`, then `execute()` again.

- **Vendus:** `GET products/pricegroups` with `page`.
- **Moloni:** `PriceClasses/getAll` with `qty` (20 per page) and `offset`. `getTotalPages()` is `null`.
