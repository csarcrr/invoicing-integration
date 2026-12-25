# Creating a Warehouse

Use `Warehouse::create()` to create a warehouse in the provider. Supported on Moloni and Vendus.

## Basic usage

```php
use CsarCrr\InvoicingIntegration\Data\WarehouseData;
use CsarCrr\InvoicingIntegration\Facades\Warehouse;

$warehouse = Warehouse::create(WarehouseData::make([
    'name' => 'Armazém Principal',
    'address' => 'Rua Nova de Mil Fontes, 35',
    'city' => 'Setúbal',
    'postalCode' => '1100-234',
    'country' => 'PT',
    'phone' => '265000000',
    'email' => 'armazem@empresa.pt',
]))->execute()->get();

echo $warehouse->id; // provider-assigned ID
```

- `get()` returns the `WarehouseData` with the provider-assigned `id`.
- When the provider does not create the warehouse, `execute()` throws `RequestFailedException` with the provider's error message.

## Moloni

The request is sent to `warehouses/insert`. The fields are mapped as follows:

| `WarehouseData` | Moloni field |
| --------------- | ------------ |
| `name`          | `title`      |
| `address`       | `address`    |
| `city`          | `city`       |
| `postalCode`    | `zip_code`   |
| `country`       | `country_id` |
| `phone`         | `phone`      |
| `email`         | `contact_email` |

- Moloni requires a `code`. Set it with `->additional(['code' => 'ARM1'])` on `WarehouseData`. The package sends it only when it is set, and Moloni rejects a warehouse without it.
- `country` is an ISO 3166-1 alpha-2 code. The package looks up the Moloni `country_id` with `countries/getAll` before the warehouse is sent, so one extra request is made when `country` is set.
- Fields that are not set are left out of the request.

The returned warehouse is mapped from the response: `id` from `warehouse_id`. The other fields are kept from the input, and the additional data you set, such as `code`, is kept. A response whose `valid` is not `1` throws `RequestFailedException` with the provider's `message`.

> [!NOTE]
> Moloni moves all stock to the first warehouse created.

## Vendus

The request is sent to `stores` with `POST`. The fields are mapped as follows:

| `WarehouseData` | Vendus field |
| --------------- | ------------------ |
| `name`          | `title`            |
| `address`       | `address`          |
| `city`          | `local`            |
| `postalCode`    | `postalcode`       |
| `country`       | not sent           |
| `phone`         | `phone`            |
| `email`         | `email`            |
| none            | `type`, always `warehouse` |

- `country` is not sent, because the Vendus store request has no country field.
- The package does not generate a `code`.
- Fields that are not set are left out of the request.

The returned warehouse is mapped from the response: `id` from the response `id`. The other fields are kept from the input. The remaining response fields, such as `type`, `city`, `country` and `status`, are in `getAdditionalData()`.

On Vendus, a store is a record tied to the account's subscription, and each store record has a `type`: `store` or `warehouse`. A Vendus warehouse is a store record whose type is `warehouse`. The package calls both a warehouse.

> [!NOTE]
> The Vendus v1.2 documentation lists `type` on the store responses and on the `GET stores` filter, but not on the `POST stores` request. If Vendus ignores it, the record is created as a `store`. Read `getAdditionalData()['type']` on the returned warehouse to see which type was created.
>
> The provider decides whether the account can have another store.

## Reference

See also:

- [Warehouses Overview](README.md)
- [Finding Warehouses](finding-warehouses.md)
- [API Reference – ShouldCreateWarehouse](../api-reference.md#shouldcreatewarehouse-contract)
