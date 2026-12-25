# Getting an Invoice

Use `Invoice::fetch()` to read back one stored document by its provider ID, for example a document created earlier with `Invoice::create()`.

## Basic usage

```php
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

$invoice = Invoice::fetch(InvoiceData::make(['id' => 123456]))->execute()->get();

$invoice->id;
$invoice->sequence;  // e.g. "FR A/12" on Moloni, "FR 01P2026/12" on Vendus
$invoice->total;     // gross total in cents
$invoice->totalNet;  // net total in cents
$invoice->type;      // ?InvoiceType, null when the provider type is unknown
$invoice->atcud;     // null when the provider returns no ATCUD or an empty one
```

- Pass the provider ID (`id`), not the sequence.
- Without an `id`, `Invoice::fetch()` throws `InvalidArgumentException` with `Invoice ID is required.`
- When the provider has no document with that ID, `execute()` throws `RequestFailedException`.
- `output` is not filled. `Invoice::fetch()` does not fetch the PDF or the ESC/POS output.
- Response fields the package does not map are kept with `getAdditionalData()`.

## Document Contents

`fetch()` also fills these when the response has them:

| Property | Content |
| --- | --- |
| `items` | `ItemData` lines |
| `payments` | `PaymentData` entries |
| `client` | `ClientData` |
| `notes` | Document notes |
| `date` | Document date (`Carbon`) |
| `reference` | Your own reference: `external_reference` on Vendus, `your_reference` on Moloni |
| `documentSeriesId` | Document series ID: `register_id` on Vendus, `document_set_id` on Moloni |
| `percentageDiscount`, `amountDiscount` | Document discounts |
| `transport` | `TransportData` |
| `multibancoReference` | `MultibancoReferenceData`, on Vendus only |

Response values that no property carries are in the `getAdditionalData()` of the DTO they belong to. A payment `method` is `null` when the provider payment method cannot be matched.

```php
foreach ($invoice->items as $item) {
    $item->price; // gross, in cents
    $item->getAdditionalData();
}
```

## Vendus

The request is sent to `GET documents/{id}`. `id` is mapped from `id`, `sequence` from `number`, `total` from `amount_gross` and `totalNet` from `amount_net`. `atcud` is mapped from `atcud`. `type` is mapped from `type`; an unknown type is `null`.

`observations` maps to `notes` and `movement_of_goods` to `transport`, which is filled only when both load and land points are returned. Payment ids map to `PaymentMethod` through the configured `payments`.

## Moloni

The request is sent to `documents/getOne` with `document_id`. Moloni returns only the first document that matches, so the package sends only `document_id`.

`id` is the ID you passed. `sequence` is built from `document_type.saft_code`, `document_set.name` and `number`, as on `Invoice::create()`. `total` is mapped from `net_value` and `totalNet` is `net_value - taxes_value`. `type` is mapped from `document_type.saft_code`; an unknown code keeps the `type` you passed, and is `null` when you passed none. `atcud` is mapped from `atcud`, and an empty value is `null`.

Line prices are converted to gross with the first tax of the line. `products[].summary` maps to the item `note`. The client comes from the `entity_*` fields. A document with payments makes one extra request to `paymentMethods/getAll`, and one with delivery countries one to `countries/getAll`. `transport` is filled only when a delivery address is returned.

## Reference

See also:

- [Invoices Overview](README.md)
- [Creating an Invoice](creating-an-invoice.md)
- [API Reference – ShouldFetchInvoice](../api-reference.md#shouldfetchinvoice-contract)
