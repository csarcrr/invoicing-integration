# Creating an Item

Use `Item::create()` to register a product or service in the provider's catalog.

## Basic example

```php
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\ItemType;
use CsarCrr\InvoicingIntegration\Facades\Item;

$item = ItemData::make([
    'name'  => 'Widget Pro',
    'type'  => ItemType::Product,
    'price' => 5000, // €50.00 (in cents)
]);

$created = Item::create($item)->execute()->get();

echo $created->id; // provider-assigned ID
```

## Complete example

```php
use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\ItemType;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Enums\Unit;
use CsarCrr\InvoicingIntegration\Facades\Item;

$item = ItemData::make([
    'name'         => 'Widget Pro',
    'reference'    => 'WGT-001',
    'description'  => 'High-quality widget for professional use',
    'price'        => 2999,             // €29.99
    'tax'          => ItemTax::NORMAL,
    'type'         => ItemType::Product,
    'barcode'      => '5601234567890',
    'category'     => CategoryData::make(['id' => 3]),
    'unit'         => Unit::UNIT,
    'controlStock' => true,
    'enabled'      => true,
]);

$created = Item::create($item)->execute()->get();
```

## Available fields

The `Default` column shows what is sent when a field is omitted on create. `ItemData` itself holds `null` for omitted fields.

| Field          | Type            | Default             | Description                                     |
| -------------- | --------------- | ------------------- | ----------------------------------------------- |
| `name`         | `?string`       | `null`              | Product name (sent as `title` to provider)      |
| `reference`    | `mixed`         | `null`              | SKU / product code                              |
| `description`  | `?string`       | `null`              | Longer description                              |
| `price`        | `?int`          | `null`              | Gross price in cents (e.g. `2999` = €29.99)     |
| `tax`          | `?ItemTax`      | `null`              | VAT rate                                        |
| `taxExemptionReason` | `?string`       | `null`  | Exemption reason code (see [Finding Tax Exemptions](../taxes/finding-tax-exemptions.md)), only with `tax` `ItemTax::EXEMPT` |
| `taxExemptionLaw`    | `?string`       | `null`  | Legal reference for the exemption. Vendus only; Moloni does not store it |
| `type`         | `?ItemType`     | `ItemType::Product` | Product or service classification               |
| `barcode`      | `?string`       | `null`              | EAN/barcode                                     |
| `category`     | `?CategoryData` | `null`              | Product category (must have provider `id`)      |
| `unit`         | `?ShouldBeUnit` | `null`              | Unit of measure — use `Unit` enum               |
| `controlStock` | `?bool`         | `true`              | Track stock for this item                       |
| `enabled`      | `?bool`         | `true`              | Whether the item is active in the provider. Sent as `status` on Vendus and `visibility_id` on Moloni |
| `stockCategory` | `?StockCategory` | `null`            | Stock category of the item, see [StockCategory](../api-reference.md#stockcategory) |
| `minimumStock` | `null\|int\|float` | `null`           | Low-stock threshold                             |
| `stock`        | `?Collection<ItemStockData>` | `null`   | Opening stock per warehouse                     |
| `suppliers`    | `?Collection<ItemSupplierData>` | `null` | Suppliers of the item and what each one charges |

> [!WARNING]
> Moloni does not document `visibility_id` as a `products/insert` parameter. The package relies on Moloni accepting it, which was confirmed against the API, but Moloni can change this without notice.

## Stock category, minimum stock and opening stock

```php
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\ItemStockData;
use CsarCrr\InvoicingIntegration\Enums\StockCategory;

$item = ItemData::make([
    'name' => 'Widget Pro',
    'stockCategory' => StockCategory::Merchandise,
    'minimumStock' => 5,
    'stock' => [
        ItemStockData::make(['warehouseId' => 3, 'quantity' => 20]),
    ],
]);
```

`itemId` is not needed on `ItemStockData` for a new item.

| `ItemData`             | Vendus                       | Moloni                      |
| ---------------------- | ---------------------------- | --------------------------- |
| `stockCategory`        | `stock.type`                 | `at_product_category`       |
| `minimumStock`         | `stock.stores[].stock_alert` | `minimum_stock`             |
| `stock[].warehouseId`  | `stock.stores[].id`          | `warehouses[].warehouse_id` |
| `stock[].quantity`     | `stock.stores[].stock`       | `warehouses[].stock`        |

- **Vendus:** `minimumStock` is sent on each entry of `stock`. On read, each store's threshold is the `alert` key in the additional data of that `ItemStockData`.
- **Moloni:** the category `B` has no `StockCategory` case. Send it with `->additional(['at_product_category' => 'B'])`; a fetched item keeps it in the additional data. A `stockCategory` wins over the additional key.

> [!NOTE]
> The package sets no default `stockCategory`. When the provider requires one, its error reaches you.

## Suppliers and cost

```php
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\ItemSupplierData;

$item = ItemData::make([
    'name' => 'Widget Pro',
    'suppliers' => [
        ItemSupplierData::make(['supplierId' => 7, 'cost' => 950, 'reference' => 11]),
    ],
]);
```

| `ItemSupplierData` | Vendus          | Moloni                    |
| ------------------ | --------------- | ------------------------- |
| `supplierId`       | Not sent        | `suppliers[].supplier_id` |
| `cost` (cents)     | `prices.supply` | `suppliers[].cost_price`  |
| `reference`        | `supplier_code` | `suppliers[].reference`   |

`reference` is the supplier's own code for the item. `cost` is sent as you set it, with no tax calculation.

- **Vendus:** an item has one supplier code and one cost, so only the first entry is sent. It is not linked to a supplier.
- **Moloni:** every entry is sent. `supplierId` comes from [`Supplier::find()`](../suppliers/finding-suppliers.md). Moloni documents `supplier_id` and `cost_price` as required and `reference` as a whole number.

## Fields the provider requires

The package sends what you set and does not check these fields itself. When one is missing, the provider rejects the request and `execute()` throws `RequestFailedException` with the provider's message.

| Field                | Vendus                     | Moloni                                         |
| -------------------- | -------------------------------- | ---------------------------------------------- |
| `unit`               | Required                         | Required                                       |
| `reference`          | Optional, generated when omitted | Required, unique                               |
| `price`              | Optional, `0` when omitted       | Required                                       |
| `tax`                | Optional, `ItemTax::NORMAL` when omitted | Required, unless `taxExemptionReason` is set |
| `taxExemptionReason` | Optional                         | Required when `tax` is `ItemTax::EXEMPT`       |

On Moloni, a missing `category` throws `MissingCategoryException` before any request.

Moloni reads `stock`, and the tax line's `order` and `cumulative`, from the additional data. They are sent as `0` when not set. Set them with `->additional(['stock' => 5, 'order' => 0, 'cumulative' => 0])` on `ItemData`. Vendus does not read these keys.

## Units

`ItemData->unit` accepts any enum that implements the `ShouldBeUnit` contract. The package ships with `Unit` as a default implementation:

```php
use CsarCrr\InvoicingIntegration\Enums\Unit;

// Unit::KG  ('kg')
// Unit::UNIT ('unit')
```

You can also define your own enum for units not covered by the default:

```php
use CsarCrr\InvoicingIntegration\Contracts\ShouldBeUnit;

enum MyUnit: string implements ShouldBeUnit
{
    case LITRE = 'litre';
    case HOUR  = 'hour';
}
```

Every unit's string `value` must be mapped to a provider ID in your config. The resolver uses this mapping to translate the enum value into the ID the provider expects:

```php
// config/invoicing-integration.php
'units' => [
    'unit'  => env('VENDUS_UNIT_UNIT_ID'),
    'kg'    => env('VENDUS_UNIT_KG_ID'),
    'litre' => env('VENDUS_UNIT_LITRE_ID'),
    'hour'  => env('VENDUS_UNIT_HOUR_ID'),
],
```

If the unit value has no matching key in the config, a `CouldNotGetUnitIdException` is thrown.

The created item reads its unit back from the provider's unit id, so `unit` is always a `Unit` case. A custom unit, such as `MyUnit::LITRE`, reads back as `null`.

## Categories

Pass a `CategoryData` with the provider-assigned category `id`:

```php
use CsarCrr\InvoicingIntegration\Data\CategoryData;

$item = ItemData::make([
    'name'     => 'Widget',
    'category' => CategoryData::make(['id' => 3]),
]);
```

## Accessing the result

After `execute()`, `get()` returns the created item as the provider stored it, mapped like [`Item::fetch()`](getting-an-item.md). Fields you did not set hold the provider's values, such as a generated `reference` on Vendus.

```php
$created = Item::create($item)->execute()->get();

$created->id;        // provider-assigned ID
$created->name;      // item name
$created->reference; // SKU
$created->unit;      // Unit enum, read back from the provider's unit id
$created->enabled;   // whether the item is active
```

- **Vendus:** the item is mapped from the create response, which is the full product.
- **Moloni:** `products/insert` only returns the product id, so the package reads the product with `products/getOne` (a second request). Moloni does not store `taxExemptionLaw`, so it is `null`.

### Additional response data

The provider response may contain fields that the package does not explicitly map onto `ItemData`. Those fields are stored as additional data on the DTO and can be accessed via `getAdditionalData()`:

```php
$created = Item::create($item)->execute()->get();

$created->getAdditionalData(); // fields from the provider response not handled by the package
```

## Error handling

```php
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Vendus\CouldNotGetUnitIdException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;

try {
    $created = Item::create($item)->execute()->get();
} catch (CouldNotGetUnitIdException $e) {
    // Unit not mapped in config
    Log::error('Unit configuration missing', ['message' => $e->getMessage()]);
} catch (RequestFailedException $e) {
    // Provider rejected the request
    Log::error('Item creation failed', ['message' => $e->getMessage()]);
}
```

For a full list of exceptions, see [Handling Errors](../handling-errors.md).
