# Creating a Payment Method

Use `PaymentMethod::create()` to register a payment method in the provider.

## Example

```php
use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod as PaymentMethodEnum;
use CsarCrr\InvoicingIntegration\Facades\PaymentMethod;

$paymentMethod = PaymentMethodData::make([
    'name' => 'Multibanco',
    'type' => PaymentMethodEnum::MB,
]);

$created = PaymentMethod::create($paymentMethod)->execute()->get();

echo $created->id; // provider-assigned ID
```

## Available fields

| Field  | Type             | Default | Description                               |
| ------ | ---------------- | ------- | ----------------------------------------- |
| `name` | `string`         | —       | Required. Name of the payment method      |
| `type` | `?PaymentMethod` | `null`  | Kind of payment method                    |
| `id`   | `?int`           | `null`  | Provider-assigned ID, filled after create |

`PaymentMethodData::make()` throws a `CannotCreateData` exception when `name` is missing.

## Moloni

The request is sent to `paymentMethods/insert` with `name` and three flags. The flags come from `type`:

| `type`                                      | `is_numerary` | `is_mb` | `is_credit` |
| ------------------------------------------- | ------------- | ------- | ----------- |
| `MONEY`                                     | `1`           | `0`     | `0`         |
| `MB`                                        | `0`           | `1`     | `0`         |
| `CREDIT_CARD`                               | `0`           | `0`     | `1`         |
| `MONEY_TRANSFER`, `CURRENT_ACCOUNT`, `null` | `0`           | `0`     | `0`         |

Moloni has no flag for `MONEY_TRANSFER` or `CURRENT_ACCOUNT`, so a method created with one of them comes back from `PaymentMethod::find()` with `type` set to `null`.

The returned `payment_method_id` is set as `id`. Other response fields are available through `getAdditionalData()`.

## Vendus

The request is sent to `documents/paymentmethods` with `POST`. The fields are mapped as follows:

| `PaymentMethodData` | Vendus field |
| ------------------- | ------------ |
| `name`              | `title`      |
| `type`              | `type`       |

| `type`            | Vendus `type` |
| ----------------- | ------------- |
| `MONEY`           | `NU`          |
| `MB`              | `CD`          |
| `CREDIT_CARD`     | `CC`          |
| `CURRENT_ACCOUNT` | `DNP`         |
| `MONEY_TRANSFER`  | `TB`          |
| `null`            | not sent      |

Set the Vendus-only fields with `->additional([...])` on `PaymentMethodData`, using the Vendus field names: `change` (`1` or `0`, whether it allows change) and `status` (`on` or `off`). They are sent only when set. For a Vendus type with no `PaymentMethod` case, leave `type` empty and set the code, for example `->additional(['type' => 'CH'])`. The `type` of `PaymentMethodData` wins when both are set.

The returned payment method is mapped from the response: `id`, `name` from `title` and `type`. The other response fields and the raw Vendus `type` code are available through `getAdditionalData()`.

> [!NOTE]
> Vendus requires `type`. A payment method sent without it throws `RequestFailedException` with the Vendus error.

## Error handling

```php
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;

try {
    $created = PaymentMethod::create($paymentMethod)->execute()->get();
} catch (RequestFailedException $e) {
    Log::error('Payment method creation failed', ['message' => $e->getMessage()]);
}
```

For a full list of exceptions, see [Handling Errors](../handling-errors.md).
