# Features

Need to check if a feature is supported before you start coding? This page provides a quick reference matrix showing what's implemented across different providers and document types.

The columns show what's implemented for each provider: **Vendus**, **Moloni**, and **Invoice Express**.

**Document types at a glance:**

| Code | Name                                     | Use Case                                        |
| ---- | ---------------------------------------- | ----------------------------------------------- |
| FT   | Fatura (Invoice)                         | Standard invoice for sales on credit            |
| FR   | Fatura-Recibo (Invoice-Receipt)          | Invoice + immediate payment confirmation        |
| RG   | Recibo (Receipt)                         | Payment receipt for a previously issued invoice |
| FS   | Fatura Simplificada (Simplified Invoice) | Quick invoices for small amounts (< €1000)      |
| NC   | Nota de Crédito (Credit Note)            | Refunds, returns, or invoice corrections        |

### Legend

- ✅ — Implemented
- ❌ — Not Implemented
- ⛔ — Not applicable

## Item Management

Features for managing items (product catalog) independently of invoices.

|               | Vendus | Moloni | Invoice Express |
| ------------- | ------------ | ------ | --------------- |
| Create Item   | ✅           | ✅     | ❌              |
| Update Item   | ✅           | ✅     | ❌              |
| Delete Item   | ✅           | ✅     | ❌              |
| Get Item      | ✅           | ✅     | ❌              |
| List Items    | ✅           | ✅     | ❌              |

## Item Stock Management

Features for moving item stock. Current stock is read through `Item::fetch()`; see [Getting an Item](items/getting-an-item.md#stock).

|                 | Vendus | Moloni | Invoice Express |
| --------------- | ------------ | ------ | --------------- |
| Move Stock      | ✅           | ✅     | ❌              |
| Transfer Stock  | ✅           | ✅     | ❌              |
| Find Stock Movements | ✅      | ✅     | ❌              |

## Client Management

Features for managing clients independently of invoices.

|               | Vendus | Moloni | Invoice Express |
| ------------- | ------------ | ------ | --------------- |
| Create Client | ✅           | ✅     | ❌              |
| Get Client    | ✅           | ✅     | ❌              |
| Update Client | ✅           | ✅     | ❌              |
| Delete Client | ✅           | ✅     | ❌              |
| List Clients  | ✅           | ✅     | ❌              |

## Supplier Management

|                 | Vendus | Moloni | Invoice Express |
| --------------- | ------------ | ------ | --------------- |
| Create Supplier | ✅           | ✅     | ❌              |
| Get Supplier    | ✅           | ✅     | ❌              |
| Update Supplier | ✅           | ✅     | ❌              |
| List Suppliers  | ✅           | ✅     | ❌              |

## Price Group Management

|                    | Vendus | Moloni | Invoice Express |
| ------------------ | ------------ | ------ | --------------- |
| Create Price Group | ✅           | ✅     | ❌              |
| List Price Groups  | ✅           | ✅     | ❌              |

## User Management

|            | Vendus | Moloni | Invoice Express |
| ---------- | ------------ | ------ | --------------- |
| List Users | ✅           | ✅     | ❌              |

## Salesman Management

|               | Vendus | Moloni | Invoice Express |
| ------------- | ------------ | ------ | --------------- |
| List Salesmen | ✅           | ✅     | ❌              |

## Due Date Management

Features for managing due dates (payment terms) independently of invoices.

|                 | Vendus | Moloni | Invoice Express |
| --------------- | ------------ | ------ | --------------- |
| Create Due Date | ❌           | ✅     | ❌              |
| List Due Dates  | ✅           | ✅     | ❌              |

## Payment Method Management

Features for managing the payment methods stored in the provider.

|                       | Vendus | Moloni | Invoice Express |
| --------------------- | ------------ | ------ | --------------- |
| Create Payment Method | ✅           | ✅     | ❌              |
| List Payment Methods  | ✅           | ✅     | ❌              |

## Company Management

Features for listing the companies the provider user has access to.

|                | Vendus | Moloni | Invoice Express |
| -------------- | ------------ | ------ | --------------- |
| List Companies | ✅           | ✅     | ❌              |
| Get Company    | ✅           | ✅     | ❌              |

## Tax Management

Features for managing the taxes stored in the provider.

|             | Vendus | Moloni | Invoice Express |
| ----------- | ------------ | ------ | --------------- |
| Create Tax  | ❌           | ✅     | ❌              |
| List Taxes  | ✅           | ✅     | ❌              |
| List Tax Exemptions | ✅    | ✅     | ❌              |

## Category Management

Features for managing the categories stored in the provider.

|                 | Vendus | Moloni | Invoice Express |
| --------------- | ------------ | ------ | --------------- |
| Create Category | ✅           | ✅     | ❌              |
| List Categories | ✅           | ✅     | ❌              |
| Get Category    | ✅           | ✅     | ❌              |
| Update Category | ✅           | ✅     | ❌              |
| Delete Category | ✅           | ✅     | ❌              |

## Unit Management

Features for managing the units stored in the provider.

|             | Vendus | Moloni | Invoice Express |
| ----------- | ------------ | ------ | --------------- |
| Create Unit | ✅           | ✅     | ❌              |
| List Units  | ✅           | ✅     | ❌              |

## Warehouse Management

Features for managing the warehouses (Moloni) or stores (Vendus) stored in the provider.

|                  | Vendus | Moloni | Invoice Express |
| ---------------- | ------------ | ------ | --------------- |
| Create Warehouse | ✅           | ✅     | ❌              |
| List Warehouses  | ✅           | ✅     | ❌              |
| Update Warehouse | ✅           | ✅     | ❌              |

## Document Type Management

Features for listing the document types stored in the provider.

|                     | Vendus | Moloni | Invoice Express |
| ------------------- | ------------ | ------ | --------------- |
| List Document Types | ✅           | ✅     | ❌              |

## Invoice Management

Features for reading the invoices stored in the provider.

|             | Vendus | Moloni | Invoice Express |
| ----------- | ------------ | ------ | --------------- |
| Get Invoice | ✅           | ✅     | ❌              |
| Find Invoices | ✅         | ✅     | ❌              |
| Get Invoice PDF | ✅       | ✅     | ❌              |
| Cancel Invoice | ✅       | ✅     | ❌              |

## Invoicing

Features that apply when issuing an Invoicing.

<div class="matrix-wrapper">

<table class="matrix">
  <thead>
    <tr>
      <th rowspan="2">Feature</th>
      <th colspan="3">FT</th>
      <th colspan="3">FR</th>
      <th colspan="3">RG</th>
      <th colspan="3">FS</th>
      <th colspan="3">NC</th>
    </tr>
    <tr>
      <th>Vendus</th><th>Moloni</th><th>Invoice Express</th>
      <th>Vendus</th><th>Moloni</th><th>Invoice Express</th>
      <th>Vendus</th><th>Moloni</th><th>Invoice Express</th>
      <th>Vendus</th><th>Moloni</th><th>Invoice Express</th>
      <th>Vendus</th><th>Moloni</th><th>Invoice Express</th>
    </tr>
  </thead>

  <tbody>
    <tr>
      <td><a href="/#/features?id=client">Client</a></td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
    </tr>
    <tr>
      <td><a href="/#/features?id=item">Item</a></td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>⛔</td><td>⛔</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
    </tr>
    <tr>
      <td><a href="/#/features?id=payment">Payment</a></td>
      <td>✅</td><td>❌</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>❌</td><td>❌</td>
    </tr>
    <tr>
      <td>Due Date</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>⛔</td><td>⛔</td><td>❌</td>
      <td>⛔</td><td>⛔</td><td>❌</td>
      <td>⛔</td><td>⛔</td><td>❌</td>
      <td>⛔</td><td>⛔</td><td>❌</td>
    </tr>
    <tr>
      <td><a href="/#/features?id=transport">Transport</a></td>
      <td>❌</td><td>✅</td><td>❌</td>
      <td>⛔</td><td>✅</td><td>❌</td>
      <td>⛔</td><td>⛔</td><td>❌</td>
      <td>⛔</td><td>✅</td><td>❌</td>
      <td>⛔</td><td>⛔</td><td>❌</td>
    </tr>
    <tr>
      <td>Related Document</td>
      <td>✅</td><td>❌</td><td>❌</td>
      <td>✅</td><td>❌</td><td>❌</td>
      <td>✅</td><td>✅</td><td>❌</td>
      <td>✅</td><td>❌</td><td>❌</td>
      <td>❌</td><td>✅</td><td>❌</td>
    </tr>
  </tbody>
</table>

</div>

### Other document types

|                                  | Vendus | Moloni | Invoice Express |
| -------------------------------- | ------------ | ------ | --------------- |
| Quote (OT)                       | ✅           | ✅     | ❌              |
| Order (EC)                       | ✅           | ✅     | ❌              |
| Delivery Note (GR)               | ✅           | ✅     | ❌              |
| Own Assets Movement Guide (GA)   | ✅           | ✅     | ❌              |

### Common to all invoicing types

Features that are "shared" between multiple Invoicing types.

#### Outputting

|               | Vendus | Moloni | Invoice Express |
| ------------- | ------------ | ------ | --------------- |
| Save as PDF   | ✅           | ✅     | ❌              |
| Obtain ESCPOS | ✅           | ❌     | ❌              |

Moloni documents can also be created as drafts with `asDraft()`.

#### Client

|               | Vendus | Moloni | Invoice Express |
| ------------- | ------------ | ------ | --------------- |
| Name          | ✅           | ❌     | ❌              |
| VAT           | ✅           | ❌     | ❌              |
| Address       | ✅           | ❌     | ❌              |
| City          | ✅           | ❌     | ❌              |
| Postal Code   | ✅           | ❌     | ❌              |
| Country       | ✅           | ❌     | ❌              |
| E-mail        | ✅           | ❌     | ❌              |
| Phone         | ✅           | ❌     | ❌              |
| IRS Retention | ✅           | ❌     | ❌              |

On Moloni the client is linked through its `id` (the Moloni `customer_id`); the fields above are not sent with the invoice.

#### Item

|                                 | Vendus | Moloni | Invoice Express |
| ------------------------------- | ------------ | ------ | --------------- |
| Reference                       | ✅           | ❌     | ❌              |
| Item ID                         | ❌           | ✅     | ❌              |
| Description                     | ✅           | ✅     | ❌              |
| Price                           | ✅           | ✅     | ❌              |
| Tax                             | ✅           | ✅     | ❌              |
| Tax exempt with reason          | ✅           | ✅     | ❌              |
| Type                            | ✅           | ❌     | ❌              |
| Percentage Discount             | ✅           | ✅     | ❌              |
| Amount Discount                 | ✅           | ❌     | ❌              |
| Related Document (Credit Notes) | ✅           | ✅     | ❌              |

#### Payment

|                              | Vendus | Moloni | Invoice Express |
| ---------------------------- | ------------ | ------ | --------------- |
| Amount                       | ✅           | ✅     | ❌              |
| Method (with integration ID) | ✅           | ✅     | ❌              |

#### Transport

Only applies to certain types of documents - See "Transport" compatibility in each type.

|                                                   | Vendus | Moloni | Invoice Express |
| ------------------------------------------------- | ------------ | ------ | --------------- |
| Origin (address, postal_code, city, country)      | ✅           | ❌     | ❌              |
| Destination (address, postal_code, city, country) | ✅           | ❌     | ❌              |
| Global Invoicing Transport                        | ❌           | ❌     | ❌              |
| Choose integration store for stock movement       | ❌           | ❌     | ❌              |
| Vehicle License Plate                             | ✅           | ❌     | ❌              |

---

For more details on each feature, see the relevant documentation sections or the source code.
