# Deleting a Category

```php
use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Facades\Category;

Category::delete(CategoryData::make(['id' => 3]))->execute();
```

`execute()` returns nothing. Without an `id`, `InvalidArgumentException` (`Category ID is required.`) is thrown before any request.

- **Vendus:** `PATCH products/categories/{id}` with `status` `delete`.
- **Moloni:** `productCategories/delete` with `category_id`. A response whose `valid` is not `1` throws `RequestFailedException`.
