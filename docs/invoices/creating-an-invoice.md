# Creating an Invoice

The simplest invoice requires an item and payment. No client details needed for final consumer invoices:

```php
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::InvoiceReceipt,
    'items' => [
        ItemData::make([
            'reference' => 'PHONE-CASE-BLK',
            'note' => 'Silicone Phone Case - Black',
            'price' => 1499,
        ]),
    ],
    'payments' => [
        PaymentData::make([
            'method' => PaymentMethod::MONEY,
            'amount' => 1499,
        ]),
    ],
]);

$result = Invoice::create($invoiceData)->execute()->get();
```

This creates an **FR (Invoice-Receipt)** document for a final consumer.

## Invoice with Customer Details

Include customer billing information:

```php
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::InvoiceReceipt,
    'client' => ClientData::make([
        'name' => 'Ana Rodrigues',
        'vat' => '987654321',
        'email' => 'ana.rodrigues@email.pt',
        'address' => 'Rua do Comércio, 88',
        'city' => 'Porto',
        'postalCode' => '4000-150',
        'country' => 'PT',
        'phone' => '912345678',
    ]),
    'items' => [
        ItemData::make([
            'reference' => 'LAPTOP-ULTRA-13',
            'note' => 'UltraBook Pro 13" - Intel i7, 16GB RAM, 512GB SSD',
            'price' => 129900,
            'quantity' => 1,
        ]),
        ItemData::make([
            'reference' => 'MOUSE-WIRELESS',
            'note' => 'Ergonomic Wireless Mouse',
            'price' => 3999,
            'quantity' => 1,
        ]),
    ],
    'payments' => [
        PaymentData::make([
            'method' => PaymentMethod::CREDIT_CARD,
            'amount' => 133899,
        ]),
    ],
]);

$result = Invoice::create($invoiceData)->execute()->get();

if ($result->output) {
    $result->output->save('invoices/' . $result->output->fileName);
}
```

**Validation rules:**

- If you provide a client with only a name (no VAT), an exception is thrown
- If you provide an empty VAT string, an exception is thrown
- For final consumer invoices, do **not** call `client()` at all

## Adding Items

Items represent products or services on the invoice:

```php
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;

$items = [
    ItemData::make([
        'reference' => 'HDMI-CABLE-2M',
        'note' => 'HDMI 2.1 Cable - 2 meters',
        'price' => 1999,
        'quantity' => 3,
    ]),
    ItemData::make([
        'reference' => 'REPAIR-SERVICE',
        'note' => 'Computer Repair Service',
        'price' => 5000,
        'quantity' => 1.5,
    ]),
];

$invoiceData = InvoiceData::make([
    'items' => $items,
    // ...payments, client, etc.
]);
```

> [!NOTE]
> Quantity must be greater than zero. Setting zero or negative values throws an `UnsupportedQuantityException`.

### Applying Discounts

You can offer percentage or fixed amount discounts on individual items:

```php
// 10% discount (e.g., loyalty program)
$item = ItemData::make([
    'reference' => 'SPEAKER-BT',
    'note' => 'Bluetooth Speaker',
    'price' => 7999,
    'quantity' => 1,
    'percentageDiscount' => 10, // 10% off
]);

// Fixed discount (e.g., coupon code)
$item = ItemData::make([
    'reference' => 'KEYBOARD-MECH',
    'note' => 'Mechanical Gaming Keyboard',
    'price' => 12999,
    'quantity' => 1,
    'amountDiscount' => 2000, // 20.00 off
]);
```

> [!WARNING]
> Moloni does not support `amountDiscount`. It is not sent, so the item is invoiced without that discount. Use `percentageDiscount` instead.

### Tax Configuration

Set specific tax rates or exemptions:

```php
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Facades\TaxExemption;

// Standard VAT (default behavior)
$item = ItemData::make([
    'reference' => 'PRODUCT-001',
    'price' => 1000,
    'tax' => ItemTax::NORMAL, // 23% VAT
]);

// Tax-exempt item (e.g., educational materials)
$exemption = TaxExemption::find()->execute()->get()->firstWhere('code', 'M04');

$items[] = ItemData::make([
    'reference' => 'TEXTBOOK-MATH',
    'note' => 'Mathematics Textbook - University Level',
    'price' => 4500,
    'tax' => ItemTax::EXEMPT,
    'taxExemptionReason' => $exemption->code,
    'taxExemptionLaw' => $exemption->getAdditionalData()['law'][0] ?? null,
]);
```

> [!NOTE]
> Tax exemption reason is only valid when `ItemTax::EXEMPT` is set. `TaxExemption::find()` lists the exemption reasons stored in your provider. See
> [Tax Exemptions](invoices/tax-exemption.md?id=working-with-tax-exemptions-1) for the steps and validation rules.

## Adding Payments

Payments are **required** for certain document types (FR, FS, RG, NC):

```php
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::InvoiceReceipt,
    'payments' => [
        PaymentData::make([
            'method' => PaymentMethod::CREDIT_CARD,
            'amount' => 15498,
        ]),
    ],
]);
```

### Split Payments

Customers sometimes pay with multiple methods (e.g., part cash, part card):

```php
$payments = [
    PaymentData::make([
        'method' => PaymentMethod::MONEY,
        'amount' => 5000,
    ]),
    PaymentData::make([
        'method' => PaymentMethod::CREDIT_CARD,
        'amount' => 8498,
    ]),
];

$invoiceData = InvoiceData::make([
    'payments' => $payments,
]);
```

> [!WARNING]
> Ensure payment method IDs are configured in your provider settings. See [Vendus Configuration](../providers/vendus/configuration.md).

## Document Types

Different document types:

```php
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::InvoiceReceipt,
]);
```

**Available types:**

| Type                          | Code | When to Use                          |
| ----------------------------- | ---- | ------------------------------------ |
| `InvoiceType::Invoice`        | FT   | Customer will pay later              |
| `InvoiceType::InvoiceReceipt` | FR   | Customer paid at time of sale        |
| `InvoiceType::InvoiceSimple`  | FS   | Simplified invoice, requires payment |
| `InvoiceType::Receipt`        | RG   | Receipt for an existing FT invoice   |
| `InvoiceType::CreditNote`     | NC   | Refunds and returns                  |
| `InvoiceType::Transport`      | GT   | Transport/shipping documents         |
| `InvoiceType::Quote`          | OT   | Quotes                               |
| `InvoiceType::Order`          | EC   | Orders                               |
| `InvoiceType::DeliveryNote`   | GR   | Delivery notes                       |
| `InvoiceType::OwnAssetsMovementGuide` | GA | Movement of own assets         |

## Document Discount

A discount on the whole document, next to the per-item ones. `amountDiscount` is in cents.

```php
$invoiceData = InvoiceData::make([
    'type' => InvoiceType::InvoiceReceipt,
    'percentageDiscount' => 5,
    'amountDiscount' => 1000, // 10.00 off
    // ...items, payments
]);
```

## Document Date

```php
use Carbon\Carbon;

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::Invoice,
    'date' => Carbon::parse('2026-01-15'), // or '2026-01-15'
    'dueDate' => DueDateTerm::Days30,      // counts from date
]);
```

Both providers receive `date` on create. It wins over an additional `date` key. Without it, the provider's or the package's current date applies.

## Your Own Reference

Set `reference` to store your own code on the document, for example an order number:

```php
$invoiceData = InvoiceData::make([
    'type' => InvoiceType::Invoice,
    'reference' => 'ORDER-1042',
]);
```

It is sent as `external_reference` on Vendus and as `your_reference` on Moloni. Moloni receipts (RG) have no reference field, so it is not sent on them.

## Document Series

Set `documentSeriesId` to the provider ID of the document series to issue under:

```php
$invoiceData = InvoiceData::make([
    'type' => InvoiceType::Invoice,
    'documentSeriesId' => 12345,
]);
```

It is sent as `register_id`, the ID of the register, on Vendus and as `document_set_id` on Moloni. Without it, Vendus chooses the register and the package sends Moloni the account's default document series.

## Multibanco Reference

Set `multibancoReference` to have the provider generate a Multibanco reference for the document:

```php
use CsarCrr\InvoicingIntegration\Data\MultibancoReferenceData;
use CsarCrr\InvoicingIntegration\Enums\MultibancoGateway;

$invoice = Invoice::create(InvoiceData::make([
    'type' => InvoiceType::Invoice,
    'items' => [ItemData::make(['reference' => 'SKU-001', 'price' => 3000])],
    'multibancoReference' => MultibancoReferenceData::make([
        'gateway' => MultibancoGateway::Ifthenpay,
    ]),
]))->execute()->get();

$invoice->multibancoReference->entity;
$invoice->multibancoReference->reference;
$invoice->multibancoReference->amount; // in cents
```

`entity`, `reference` and `amount` are filled when the provider returns the reference in its reply to the create request.

- **Vendus:** `gateway` chooses who generates the reference: `Ifthenpay` sends `ifthenpay=yes` and `Eupago` sends `eupago=yes`. Without a `gateway`, no reference is generated. To print a reference you already have, set `entity`, `reference` and `amount` instead; they are sent as `multibanco`. `Invoice::fetch()` also returns the `multibanco` data of the document.
- **Moloni:** sends `generate_mb_reference`, on FT, FR, FS and documents without a type. The gateway is the one configured in the Moloni account, so `gateway` is not sent. A reference you already have is not sent, and none is generated for it. Moloni returns the reference only on create, so `Invoice::fetch()` does not fill it.

> [!NOTE]
> Moloni generates the reference only when the document is issued, not on a draft, and when the account has a Multibanco gateway configured.

## Due Date

When payment comes later, set a due date with a `DueDateTerm`:

```php
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Enums\DueDateTerm;

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::Invoice,
    'dueDate' => DueDateTerm::Days30,
]);

Invoice::create($invoiceData)->execute();
```

Available terms: `Days0`, `Days1`, `Days7`, `Days15`, `Days30`, `Days45`, `Days60` and `Days90`. The due date sent to the provider is `date` (today when not set) plus the term's days.

The due date is sent on any document type. The provider decides whether that type accepts it.

## Notes

Add notes to the invoice (visible on the document):

```php
$invoiceData = InvoiceData::make([
    'notes' => 'Thank you for your order! Free returns within 30 days.',
    // ...other fields
]);
```

## Transport Details

For orders that require shipping with transport documentation:

```php
use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\AddressData;
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\TransportData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;

// Where the order ships from (your warehouse)
$origin = AddressData::make([
    'dateTime' => Carbon::now()->setHour(10)->setMinute(0),
    'address'  => 'Zona Industrial de Maia, Lote 42',
    'city'     => 'Maia',
    'postalCode' => '4470-000',
    'country'  => 'PT',
]);

// Where it's being delivered
$destination = AddressData::make([
    'dateTime' => Carbon::now()->addDay()->setHour(14)->setMinute(0),
    'address'  => 'Rua do Comércio, 88',
    'city'     => 'Porto',
    'postalCode' => '4000-150',
    'country'  => 'PT',
]);

$transport = TransportData::make([
    'origin'              => $origin,
    'destination'         => $destination,
    'vehicleLicensePlate' => '00-AB-00',
]);

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::Invoice,
    'client' => ClientData::make([
        'name' => 'Ana Rodrigues',
        'vat' => '987654321',
    ]),
    'transport' => $transport,
]);
```

**Transport validation rules:**

- Client information is **required** when transport details are provided
- Origin date is **required** when setting transport details
- `country` has no default: an address without one is sent without a country, and the provider decides whether it needs one. Moloni rejects a transport document without both countries

## Drafts

Call `asDraft()` before `execute()` to create the document as a draft instead of issuing it:

```php
$result = Invoice::create($invoiceData)->asDraft()->execute()->get();
```

Moloni creates the document with `status` `0` (documents are issued, `status` `1`, by default). Vendus ignores `asDraft()` and always issues the document.

## Vendus

All document types are sent to the `documents` endpoint, with the document type as `type`.

- **Client**: sent as `client`, with `id`, `vat` as `fiscal_id`, `website`, `name`, `address`, `postalCode` as `postalcode`, `city`, `phone`, `email`, `notes`, `country` and `reference` as `external_reference`. `emailNotification` is sent as `send_email` and `irsRetention` as `irs_retention`, always, as `yes` or `no` (`no` when unset). Other `ClientData` fields are not sent. A client with an empty `vat` throws `InvoiceRequiresClientVatException`.
- **Items**: `reference` is sent as `reference`; `id` as `id`; `name` as `title`; `price` as `gross_price`; `quantity` as `qty` (`1` when unset); `note` as `text`; `percentageDiscount` as `discount_percentage`; `amountDiscount` as `discount_amount`; `type` as `type_id` (product when unset); `tax` as `tax_id`; `taxExemptionReason` as `tax_exemption` and `taxExemptionLaw` as `tax_exemption_law`. Vendus needs `id` or `reference` to find the product; when the reference does not exist yet, Vendus creates the product and needs `name` as its title. When both `id` and `reference` are set, Vendus uses the product of `id`, but the document line shows the `reference` you sent; neither product is changed. `name` does not rename an existing product.
- **Payments**: `payments`, with each payment's configured payment method `id` and `amount`. On an FT, Vendus records the payments and issues a receipt (RG) for the invoice automatically.
- **Date and discounts**: `date`, `discount_percentage` and `discount_amount`.
- **Settled documents**: `settledDocuments` are added to `invoices` as `document_number`, after `relatedDocument`.
- **Due date**: sent as `date_due`.
- **Transport**: sent as `movement_of_goods`, with the origin as `loadpoint`, the destination as `landpoint` and the licence plate as `vehicle_id`. Each address sends `address`, `postalCode` as `postalcode`, `city` and, when set, `country`. The origin date and time are always sent; the destination ones only when set.
- **Related document**: on RG, sent as `invoices` with `relatedDocument` as the `document_number` of the invoice the receipt settles, so it must be the invoice number (e.g. `FT 01P2025/1`), not its `id`. On FT, FR, FS and GT, a numeric `relatedDocument` is sent as `related_document_id`; any other value is not sent. Not sent on NC, whose items carry their own reference.
- **Mode**: `mode` is sent only when `VENDUS_MODE` is set; otherwise Vendus uses the register's mode. See [Vendus configuration](../providers/vendus/configuration.md#mode).

## Moloni

Each type is sent to its own Moloni endpoint: FT `invoices`, FR `invoiceReceipts`, FS `simplifiedInvoices`, RG `receipts`, GT `billsOfLading`, NC `creditNotes`, OT `estimates`, EC `purchaseOrder`, GR `deliveryNotes`, GA `ownAssetsMovementGuides`. Without a type, the request is sent to `documents/insert` and Moloni decides the outcome.

- **Client**: the client's `id` is sent as `customer_id`. A client without an `id` is looked up by `vat` with one request to `customers/getByVat`, and the `id` of the first customer whose `vat` is exactly the client's is sent. Moloni also returns customers whose `vat` only contains the client's; they are ignored. When no customer has that exact `vat`, `CouldNotFindCustomerByVatException` is thrown; the customer is not created, so create it first with `Client::create()`. Without a client, the customer configured in `MOLONI_NO_VAT_CLIENT_ID` is used. A client with an empty `vat` still throws `InvoiceRequiresClientVatException`.
- **Items**: `id` is sent as `product_id` and `name` as the line name (`0` and empty when unset). `note`, `quantity`, `price`, `percentageDiscount`, `tax` and `taxExemptionReason` are sent; `price` is converted to a net price using the configured tax rate. `reference`, `type`, `amountDiscount` and `taxExemptionLaw` are not sent.
- **Payments**: one request to `paymentMethods/getAll` (first 50 payment methods) resolves each `payment_method_id`: the first account payment method whose type matches the payment's `method` (`MONEY`, `MB` or `CREDIT_CARD`, see [Finding Payment Methods](../payment-methods/finding-payment-methods.md#moloni)). A payment with no matching method throws `CouldNotGetPaymentMethodIdException`; `MONEY_TRANSFER` and `CURRENT_ACCOUNT` always do, because Moloni has no flag for them. Not sent on FT, OT, EC, GR and GA, so those make no lookup. On RG the sum of the payments is sent as `net_value`. On NC the payments are not sent with the credit note, whose endpoint has no payments: they are recorded as a refund, see [Credit Notes](creating-a-nc-invoice.md).
- **Discounts**: `percentageDiscount` as `financial_discount` and `amountDiscount` as `special_discount`. The value an NC credits on the invoice reflects `percentageDiscount`.
- **Due date**: sent as `expiration_date`; `InvoiceData->date`, or today, when not set. Not sent on RG. When set, one request to `maturityDates/getAll` (first 50 due dates) resolves `maturity_date_id`: the due date with the same number of days, or the closest one when none matches (the shorter one on a tie). `maturity_date_id` is not sent when the account has no due dates.
- **Transport**: the origin date, both addresses, cities and postal codes, and the licence plate are sent. Each `country` that is set is sent as `delivery_departure_country` or `delivery_destination_country`: one request to `countries/getAll` per country resolves the Moloni country id, and a code Moloni does not list throws `CouldNotGetCountryIdException`. A country that is not set is not sent; Moloni then rejects the document with `5 delivery_departure_country` (or `delivery_destination_country`). The destination date is not sent. Nothing is sent on RG.
- **Related document**: only sent on RG, as the invoice the receipt settles. It must be the numeric Moloni `document_id` and is sent with the payments total as its value. FT, FR and FS do not send it.
- **Document series**: `documentSeriesId` is sent as `document_set_id`. Without it, one request to `documentSets/getAll` (first 50 document series) resolves `document_set_id`: the account's default document series (`active_by_default`), or the first one when none is marked as default.
- **Additional data**: set with `->additional([...])` on `InvoiceData` or `PaymentData`. `date` sets the document `date` when `InvoiceData->date` is not set; with neither, it is today. `expiration_date` sets the due date only when no `dueDate` is set; a `dueDate` always sets it. Each payment's `date` is set with `->additional(['date' => ...])` on that `PaymentData`, today when not set.
- **Response**: after the insert, a second request to `documents/getOne` fetches the created document. `id` is the Moloni `document_id`, `sequence` is built as `{type} {document set name}/{number}` (e.g. `FT A/12`), `total` is the document `net_value` and `totalNet` is `net_value` minus `taxes_value`. The other fields of the fetched document are available through `getAdditionalData()`, except `products`: the document lines are the invoice `items`, and `atcud`, which is mapped to `atcud` (an empty value is `null`). On an NC with payments, `getAdditionalData()` also holds `payment_return_id`, the `document_id` of the refund. No output is returned, see [Output Formats](outputting-invoice.md).

## Quotes, Orders and Guides

```php
$quote = Invoice::create(InvoiceData::make([
    'type' => InvoiceType::Quote,
    'items' => [ItemData::make(['reference' => 'SKU-001', 'price' => 1000])],
]))->execute()->get();
```

The returned `type` is the one you asked for. Moloni names each document type with its own code, so `sequence` may not start with OT, EC, GR or GA.

> [!NOTE]
> Moloni's guide documents (GT, GR, GA) document their own required transport fields. When one is missing, Moloni's error reaches you.

## Complete Example

Full invoice with multiple items:

```php
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

$items = [
    ItemData::make([
        'reference' => 'MONITOR-4K-27',
        'note' => '27" 4K IPS Monitor - 144Hz',
        'price' => 44999,
        'quantity' => 2,
    ]),
    ItemData::make([
        'reference' => 'CABLE-DP-2M',
        'note' => 'DisplayPort 1.4 Cable - 2m',
        'price' => 1499,
        'quantity' => 2,
        'percentageDiscount' => 10,
    ]),
    ItemData::make([
        'reference' => 'SHIPPING-EXPRESS',
        'note' => 'Express Delivery (next business day)',
        'price' => 1499,
    ]),
];

$invoiceData = InvoiceData::make([
    'type' => InvoiceType::InvoiceReceipt,
    'client' => ClientData::make([
        'name' => 'Carlos Ferreira',
        'vat' => '567890123',
        'email' => 'carlos@empresa.pt',
        'address' => 'Av. da República, 200',
        'city' => 'Lisboa',
        'postalCode' => '1050-190',
        'country' => 'PT',
    ]),
    'items' => $items,
    'payments' => [
        PaymentData::make([
            'method' => PaymentMethod::MONEY_TRANSFER,
            'amount' => 94696,
        ]),
    ],
    'notes' => 'Order #12345 - Priority shipping requested',
]);

$result = Invoice::create($invoiceData)->execute()->get();

if ($result->output) {
    $pdfPath = $result->output->save('invoices/' . $result->output->fileName);
}
```

Example invoice result (`$result->toArray()`):

```json
{
    "id": 9876,
    "sequence": "FR 01P2025/1",
    "total": 94696,
    "totalNet": 76988,
    "output": {
        "format": "pdf_base64",
        "fileName": "fr_01p2025_1.pdf"
    }
}
```

---

For final consumer invoices, do not set any client. At least one item is required (except for receipts), and payment method IDs must be configured in your provider. See [Output Formats](outputting-invoice.md) for PDF and ESC/POS options.

---

Next: [Creating a Receipt (RG)](creating-a-RG-for-an-invoice.md)
