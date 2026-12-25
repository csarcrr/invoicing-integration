# Finding Users

```php
use CsarCrr\InvoicingIntegration\Facades\User;

$results = User::find()->execute();

foreach ($results->get() as $user) {
    $user->id;
    $user->name;
    $user->email;
    $user->getAdditionalData(); // the other fields the provider returns
}
```

`User::find()` takes no filters. It is paginated: use `next()`, `previous()` or `page()`, then `execute()` again.

- **Vendus:** `GET account/users` with `page`.
- **Moloni:** `users/getAll` with `qty` (20 per page) and `offset`. `getTotalPages()` is `null`.
