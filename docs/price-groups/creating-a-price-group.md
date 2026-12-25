# Creating a Price Group

```php
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Facades\PriceGroup;

$priceGroup = PriceGroup::create(PriceGroupData::make([
    'name' => 'Revendedores',
]))->execute()->get();

echo $priceGroup->id;
```

- **Vendus:** `POST products/pricegroups`, with `name` as `title`. Set `is_default` with `->additional(['is_default' => ...])`.
- **Moloni:** `PriceClasses/insert`, with `name` as `title`. `id` is the returned `price_class_id`. A response whose `valid` is not `1` throws `RequestFailedException`.
