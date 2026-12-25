# Incompatibilities

Fields that one or more providers do not support for an operation. Some are left out for every provider. Others are sent only to the providers that support them. Each table states which.

## Invoice cancel

| Field | Vendus | Moloni | Reason |
| --- | --- | --- | --- |
| `notes` | Not supported | Supported as `observation` | `PATCH documents/{id}` accepts only `id`, `stock`, `status` and `mode` (`providers-docs/vendus/openapi.json`, `Documents_PATCH`). Moloni `documents/documentCancel` accepts an `observation` (`providers-docs/moloni/dev/documents/documents/documentcancel/`). |

## Stock movement find

| Field | Vendus | Moloni | Reason |
| --- | --- | --- | --- |
| `itemId` filter | Not supported | Not supported by the package | `GET products/stockmovements` has no item filter (`providers-docs/vendus/openapi.json`), so only `warehouseId` filters. |
| `date` filter | Not supported | Not supported by the package | `GET products/stockmovements` has no date filter, so only `warehouseId` filters. |

## Supplier find

| Field | Vendus | Moloni | Reason |
| --- | --- | --- | --- |
| `email` filter | Supported by `GET suppliers` | Not supported | Moloni has no supplier search by email (`providers-docs/moloni/dev/entities/suppliers/`). The package sends it to neither provider. |

## Invoice create

| Field | Vendus | Moloni | Reason |
| --- | --- | --- | --- |
| `percentageDiscount` on RG, GT, GR, GA | Sent | Not supported | Those Moloni endpoints have no `financial_discount`. |
| `amountDiscount` on NC, OT | Sent | Not supported | `creditNotes/insert` has no `special_discount` parameter; on `estimates/insert` `special_discount` is described as a percentage. |
| `amountDiscount` on RG, GT, GR, GA | Sent | Not supported | Those Moloni endpoints have no document money discount. |
| `payments` on OT, EC, GR, GA | Sent | Not supported | Those Moloni endpoints have no payments parameter. |
| `dueDate` on GR, GA | Sent | Not supported | `deliveryNotes/insert` and `ownAssetsMovementGuides/insert` have no `expiration_date` or `maturity_date_id`. |
| `multibancoReference` on RG, GT, NC, OT, EC, GR, GA | Sent | Not supported | Moloni documents `generate_mb_reference` on FT, FR and FS only. |
| `multibancoReference->gateway` | Sent as `ifthenpay` or `eupago` | Not supported | Moloni uses the gateway configured in the account. |
| `multibancoReference` with your own `entity`, `reference` and `amount` | Sent as `multibanco` | Not supported | Moloni only generates references. |
| `reference` on RG | Sent | Not supported | `receipts/insert` has no `your_reference` parameter. |
| `relatedDocument`, `settledDocuments` on EC, GR | Sent | Not supported | The package sends associated documents to Moloni on receipts and credit notes only. |

## Invoice fetch and find

| Field | Vendus | Moloni | Reason |
| --- | --- | --- | --- |
| `multibancoReference` | Supported by `GET documents/{id}` | Not returned | Moloni returns `mb_reference` only in the reply to the insert. |

## Item create and update

| Field | Vendus | Moloni | Reason |
| --- | --- | --- | --- |
| `minimumStock` without `stock` entries | Not supported | Supported | Vendus holds the threshold per store, as `stock.stores[].stock_alert`. |
| `suppliers[]->supplierId` | Not supported | Supported | The Vendus product has no supplier ID, only `supplier_code`. |
| `suppliers` after the first entry | Not supported | Supported | The Vendus product has one `supplier_code` and one `prices.supply`. |
| `minimumStock` on read | Not mapped | Supported | Vendus returns one `alert` per store, kept on each `ItemStockData` as additional data. |

## Warehouse create and update

| Field | Vendus | Moloni | Reason |
| --- | --- | --- | --- |
| `country` | Not supported | Supported | The Vendus store requests have no country field. |
