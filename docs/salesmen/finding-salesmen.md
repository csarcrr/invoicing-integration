# Finding Salesmen

```php
use CsarCrr\InvoicingIntegration\Facades\Salesman;

$results = Salesman::find()->execute();

foreach ($results->get() as $salesman) {
    $salesman->id;
    $salesman->name;
    $salesman->getAdditionalData(); // the other fields the provider returns
}
```

`Salesman::find()` takes no filters. It is paginated: use `next()`, `previous()` or `page()`, then `execute()` again.

- **Vendus:** `GET account/users` with `page`. Vendus has no separate list of managers, so this lists the users of the account.
- **Moloni:** `salesmen/getAll` with `qty` (20 per page) and `offset`. `getTotalPages()` is `null`.
