# Finding Taxes

Use `Tax::find()` to list the taxes stored in the provider.

## Basic usage

```php
use CsarCrr\InvoicingIntegration\Facades\Tax;

$results = Tax::find()->execute();

foreach ($results->get() as $tax) {
    $tax->id;
    $tax->name;
    $tax->rate;            // float
    $tax->type;            // ItemTax enum case, or null
    $tax->fiscalZone;      // e.g. PT, PT-AC, PT-MA
    $tax->exemptionReason; // exemption reason code, e.g. M07, or null
}
```

- `get()` returns a `Collection` of `TaxData` instances.
- `Tax::find()` takes no filters and has no pagination: the provider returns the taxes in one response.

## Hidden taxes

The provider can leave some taxes out of the list. Call `withHidden()` to include them:

```php
$results = Tax::find()->withHidden()->execute();
```

It sends `all=yes` to Vendus and `with_invisible=1` to Moloni.

## Moloni

The request is sent to `taxes/getAll`. Each row is mapped as:

| Moloni field       | `TaxData`         |
| ------------------ | ----------------- |
| `tax_id`           | `id`              |
| `name`             | `name`            |
| `value`            | `rate`            |
| `vat_type`         | `type`            |
| `fiscal_zone`      | `fiscalZone`      |
| `exemption_reason` | `exemptionReason` |

`vat_type` maps to `ItemTax`: `NOR` → `NORMAL`, `INT` → `INTERMEDIATE`, `RED` → `REDUCED`, `ISE` → `EXEMPT`, `OUT` → `OTHER`. A tax that is not VAT (for example stamp duty) has no `vat_type` and maps to `null`. An empty `exemption_reason` maps to `null`.

An account can hold several taxes of the same type, one per fiscal zone (`PT`, `PT-AC`, `PT-MA`) and sometimes more than one in the same zone.

## Vendus

The request is sent to `GET taxes`. Each row is mapped as:

| Vendus field | `TaxData`                                |
| ------------ | ---------------------------------------- |
| `id`         | `type`, and the additional data `id`     |
| `title`      | `name`                                   |
| `rate`       | `rate`                                   |
| `country`    | `fiscalZone`                             |

The Vendus `id` is a tax code (`NOR`, `INT`, `RED`, `ISE`, `OUT`), not a number, so `TaxData->id` is `null`. Read the raw code with `getAdditionalData()['id']`. A code with no `ItemTax` case maps to a `null` `type`. Vendus returns no exemption reason, so `exemptionReason` is `null`.

When Vendus reports no data, `get()` is empty.

## Reference

See also:

- [Taxes Overview](README.md)
- [Creating a Tax](creating-a-tax.md)
- [API Reference – ShouldFindTax](../api-reference.md#shouldfindtax-contract)
