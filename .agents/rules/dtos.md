---
paths:
  - "src/Data/**"
---

# DTOs

All domain data uses `Spatie\LaravelData`. DTOs carry no validation rules; a missing required constructor argument throws `CannotCreateData`. Use `Optional` (from `src/Helpers/Properties.php`) when a field may be intentionally absent vs. `null`.

## One field set for every provider

- Never add a DTO field that only one provider uses. Every field must map onto every provider that supports the operation.
- A provider must work with the fields the DTO already has. When it needs a value that no shared field carries, the developer sets it in the DTO's additional data under the provider's own field name (`additional(['code' => 'ARM1'])`). The provider class reads it with `getAdditionalData()` and sends it only when set. The provider class never generates a value the developer must choose (such as a random code). When the package has a working default for a provider-only value, it keeps that default and additional data overrides it. A DTO field always wins over additional data.
- A provider-only field in a response is kept in the DTO's additional data (`additional()`, read with `getAdditionalData()`), not in a new property.
