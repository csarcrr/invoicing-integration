# TODO

## Quality of Life

1. Confirm with a live request that Vendus honours `type` on `POST /stores`. The package sends `type=warehouse`, but the v1.2 spec does not document the field on that request.

## Gaps

Operations one provider supports and the other does not expose yet.

- Vendus has no endpoint, so these cannot be implemented until Vendus adds one:
    - `DueDate::create`
    - `Tax::create`
