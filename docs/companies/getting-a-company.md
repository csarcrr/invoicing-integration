# Getting a Company

Use `Company::fetch()` to read one company by its provider ID.

```php
use CsarCrr\InvoicingIntegration\Data\CompanyData;
use CsarCrr\InvoicingIntegration\Facades\Company;

$company = Company::fetch(CompanyData::make(['id' => 12345]))->execute()->get();

$company->name; // ?string
$company->vat;
$company->getAdditionalData();
```

Without an `id`, `InvalidArgumentException` (`Company ID is required.`) is thrown before any request.

- **Vendus:** `GET account/{id}`, mapped as in [Finding Companies](finding-companies.md).
- **Moloni:** `companies/getOne` with the `company_id` you pass, instead of the configured one. An empty response throws `RequestFailedException` with `Company not found.`
