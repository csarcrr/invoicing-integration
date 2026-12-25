# Creating a Supplier

Use `Supplier::create()` to store a supplier in the provider.

```php
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Facades\Supplier;

$supplier = Supplier::create(SupplierData::make([
    'name' => 'Fornecedor Norte Lda',
    'vat' => '509999888',
    'email' => 'compras@fornecedornorte.pt',
    'phone' => '220123456',
    'website' => 'https://fornecedornorte.pt',
    'address' => 'Zona Industrial de Maia, Lote 42',
    'city' => 'Maia',
    'postalCode' => '4470-000',
    'country' => 'PT',
]))->execute()->get();

echo $supplier->id; // provider-assigned ID
```

Only the fields you set are sent. When the provider requires a field you did not set, `execute()` throws `RequestFailedException` with the provider's message.

## Field mapping

| `SupplierData` | Vendus       | Moloni       |
| -------------- | ------------ | ------------ |
| `name`         | `name`       | `name`       |
| `vat`          | `fiscal_id`  | `vat`        |
| `email`        | `email`      | `email`      |
| `phone`        | `phone`      | `phone`      |
| `website`      | `website`    | `website`    |
| `address`      | `address`    | `address`    |
| `city`         | `city`       | `city`       |
| `postalCode`   | `postalcode` | `zip_code`   |
| `country`      | `country`    | `country_id` |

`country` is an ISO 3166-1 alpha-2 code.

## Vendus

The request is sent to `POST suppliers`. Set the mobile number with `->additional(['mobile' => '912345678'])`. The returned supplier is mapped from the response.

## Moloni

The request is sent to `suppliers/insert`. The returned supplier is the one you passed, with the Moloni `supplier_id` as `id`. A response whose `valid` is not `1` throws `RequestFailedException`.

When `country` is set, the package looks up the Moloni `country_id` with `countries/getAll`. An ISO code Moloni does not know throws `CouldNotGetCountryIdException`.

These keys are sent when you set them with `->additional([...])`: `number`, `language_id`, `maturity_date_id`, `payment_method_id`, `qty_copies_document`, `fax`, `contact_name`, `contact_email`, `contact_phone`, `notes`, `discount`, `credit_limit`, `delivery_method_id` and `field_notes`. A `SupplierData` field always wins over an additional key.

```php
$supplier = SupplierData::make(['name' => 'Fornecedor Norte Lda', 'vat' => '509999888'])
    ->additional(['number' => 'F-001', 'language_id' => 1]);
```

> [!NOTE]
> Check the Moloni `suppliers/insert` documentation for the fields it requires, such as `number` and `language_id`. The package does not generate them.
