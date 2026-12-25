<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Supplier\ShouldCreateSupplier;
use CsarCrr\InvoicingIntegration\Data\CountryData;
use CsarCrr\InvoicingIntegration\Data\SupplierData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Country\Fetch as FetchCountry;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;
use function is_null;
use function throw_if;

class Create extends Supplier implements ShouldCreateSupplier
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var array<int, string> */
    protected array $additionalKeys = [
        'number',
        'language_id',
        'maturity_date_id',
        'payment_method_id',
        'qty_copies_document',
        'fax',
        'contact_name',
        'contact_email',
        'contact_phone',
        'notes',
        'discount',
        'credit_limit',
        'delivery_method_id',
        'field_notes',
    ];

    protected string $failureMessage = 'Supplier could not be created.';

    public function __construct(SupplierData $supplier)
    {
        $this->data = $supplier;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): static
    {
        $this->buildCountry();

        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if(
            (int) $response->json('valid', 0) !== 1,
            RequestFailedException::class,
            (string) $response->json('message', $this->failureMessage)
        );

        $this->data->id = (int) $response->json('supplier_id');

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    public function get(): SupplierData
    {
        return $this->data;
    }

    protected function buildUrl(): void
    {
        $this->url = 'suppliers/insert';
    }

    protected function buildPayload(): void
    {
        $additionalData = collect($this->data->getAdditionalData())->only($this->additionalKeys);

        $fields = collect([
            'vat' => $this->data->vat,
            'name' => $this->data->name,
            'email' => $this->data->email,
            'phone' => $this->data->phone,
            'website' => $this->data->website,
            'address' => $this->data->address,
            'city' => $this->data->city,
            'zip_code' => $this->data->postalCode,
        ]);

        $this->payload = $this->payload
            ->merge($additionalData)
            ->merge($fields)
            ->reject(fn (mixed $value): bool => is_null($value));
    }

    protected function buildCountry(): void
    {
        if (is_null($this->data->country)) {
            return;
        }

        $country = (new FetchCountry(CountryData::from(['iso' => $this->data->country])))->execute()->get();

        $this->payload->put('country_id', $country->id);
    }
}
