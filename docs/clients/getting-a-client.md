# Getting a Client

Retrieve an existing client from your invoicing provider using `Client::fetch()`.

## Basic Example

```php
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Facades\Client;

// Create a ClientData object with the known ID
$clientData = ClientData::make(['id' => 12345]);

// Fetch the client from the provider
$client = Client::fetch($clientData)->execute()->get();

// Access client data via public properties or $client->toArray()
$payload = $client->toArray();
```

> [!NOTE]
> On Moloni, `id` is the `customer_id`, and the customer `number` is returned as
> `reference`. `irsRetention`, `emailNotification`, `defaultPayDue`, `status` and
> `date` are not returned.

Example payload:

```json
{
    "id": 12345,
    "name": "John Doe",
    "vat": "123456789",
    "email": "john@example.com"
}
```

## Requirements

The `id` property is **required** when retrieving a client:

```php
// This will throw an InvalidArgumentException
$clientData = ClientData::make([]);
Client::fetch($clientData)->execute()->get(); // Error: Client ID is required.

// Correct usage
$clientData = ClientData::make(['id' => 12345]);
Client::fetch($clientData)->execute()->get(); // Works
```

## Retrieved Properties

After calling `execute()->get()`, the `ClientData` object is populated with all available data from the provider:

```php
$clientData = ClientData::make(['id' => 12345]);
$client = Client::fetch($clientData)->execute()->get();

// All properties are now available via public attributes
$client->id;               // "12345" (string)
$client->name;             // Client name
$client->vat;              // Tax ID / Fiscal ID
$client->email;            // Email address
$client->phone;            // Phone number
$client->address;          // Street address
$client->city;             // City
$client->postalCode;       // Postal code
$client->country;          // Country code
$client->notes;            // Internal notes
$client->irsRetention;     // IRS retention flag (bool)
$client->emailNotification;// Email notification flag (bool)
$client->defaultPayDue;    // Default payment due (DueDateTerm)
$client->reference;        // Your own client code (external reference / number)
$client->status;           // Client status
$client->date;             // Creation date (Carbon)
```

> [!NOTE]
> Properties not set in the provider are `Spatie\LaravelData\Optional`, not `null`.
>
> `id` is always a string. On Vendus, `defaultPayDue` is a `DueDateTerm` (`now` is
> returned as `Days0`) and `status` is mapped; `date` is not set. Moloni does not return `status` or `date`.
> `reference` is mapped on both providers: Vendus `external_reference`, Moloni `number`.
> `salesmanId` is mapped from Vendus `manager_id` and Moloni `salesman_id`.
> Response fields the package does not map, such as `balance` and `mobile` on
> Vendus, are available in
> `getAdditionalData()`.

## Complete Example

```php
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Facades\Client;

// Assume you stored the client ID from a previous create operation
$storedClientId = 12345;

// Retrieve the client
$clientData = ClientData::make(['id' => $storedClientId]);
$client = Client::fetch($clientData)->execute()->get();

// $client now holds the hydrated ClientData instance (see JSON example below)
```

Example provider payload (`$client->toArray()`):

```json
{
    "id": 12345,
    "name": "John Doe",
    "vat": "123456789",
    "email": "john@example.com",
    "address": "Av. da Liberdade, 1",
    "city": "Lisbon",
    "country": "PT"
}
```

## Using Retrieved Clients with Invoices

You can use a retrieved client when creating invoices:

```php
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Facades\Client;
use CsarCrr\InvoicingIntegration\Facades\Invoice;

// Retrieve existing client
$clientData = ClientData::make(['id' => 12345]);
$client = Client::fetch($clientData)->execute()->get();

// Use client in invoice
$invoiceData = InvoiceData::make([
    'type' => InvoiceType::Invoice,
    'client' => $client,
    'items' => [
        ItemData::make([
            'reference' => 'SKU-001',
            'price' => 1000,
        ]),
    ],
]);

$result = Invoice::create($invoiceData)->execute()->get();
```

## Error Handling

```php
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\UnauthorizedException;
use CsarCrr\InvoicingIntegration\Facades\Client;

try {
    $clientData = ClientData::make(['id' => 12345]);
    $client = Client::fetch($clientData)->execute()->get();
} catch (InvalidArgumentException $e) {
    // Client ID was not provided
} catch (UnauthorizedException $e) {
    // Invalid API credentials
} catch (RequestFailedException $e) {
    // Client not found or provider error
}
```

An unknown `id` throws `RequestFailedException` on both providers. Moloni answers an unknown `customer_id` with an empty response instead of an error, so the package throws `RequestFailedException` with the message `Client not found.`

---

Always store the provider-assigned `id` when creating clients for later retrieval. `get()` returns a new `ClientData` object built from the provider data; the object you passed in is not changed. Use retrieved clients to ensure invoice data matches the provider's records.

---

Back to: [Clients Overview](README.md)
