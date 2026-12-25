<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Invoice;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Invoice\ShouldFetchInvoice;
use CsarCrr\InvoicingIntegration\Data\AddressData;
use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Data\TransportData;
use CsarCrr\InvoicingIntegration\Enums\Property;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Enums\Unit;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Invoice;
use CsarCrr\InvoicingIntegration\Provider\Moloni\PaymentMethod\Find as FindPaymentMethod;
use CsarCrr\InvoicingIntegration\Provider\Moloni\ResolvesItemTax;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use CsarCrr\InvoicingIntegration\Traits\HasConfig;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

use function collect;
use function is_int;
use function throw_if;

class Fetch extends Invoice implements ShouldFetchInvoice
{
    use DetectsNoData;
    use HasConfig;
    use ResolvesItemTax;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(protected InvoiceData $invoice)
    {
        $this->data = $invoice;
        $this->payload = collect();
        $this->supportedProperties = Provider::MOLONI->supportedProperties(Property::Invoice);

        $this->buildUrl();
        $this->buildPayload();
    }

    public function get(): InvoiceData
    {
        return $this->data;
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if($this->hasNoData($response), RequestFailedException::class, 'Invoice not found.');

        /** @var array<string, mixed> $document */
        $document = $response->json();

        $this->data = $this->toInvoiceData($document);

        $this->fillItems($document);
        $this->fillPayments($document);
        $this->fillClient($document);
        $this->fillNotes($document);
        $this->fillDate($document);
        $this->fillPercentageDiscount($document);
        $this->fillAmountDiscount($document);
        $this->fillTransport($document);

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    protected function buildUrl(): void
    {
        $this->url = 'documents/getOne';
    }

    protected function buildPayload(): void
    {
        throw_if(! is_int($this->data->id), InvalidArgumentException::class, 'Invoice ID is required.');

        $this->payload->put('document_id', $this->data->id);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillItems(array $document): void
    {
        if (empty($document['products'])) {
            return;
        }

        /** @var array<int, array<string, mixed>> $lines */
        $lines = $document['products'];

        $this->data->items = collect($lines)
            ->map(fn (array $line): ItemData => $this->toLineItem($line))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function toLineItem(array $line): ItemData
    {
        $tax = $this->lineTax($line);
        $reason = (string) ($line['exemption_reason'] ?? '');
        $exemptionReason = $tax === ItemTax::EXEMPT && $reason !== '' ? $reason : null;
        $unit = $this->lineUnit($line);

        $mappedKeys = collect(['product_id', 'name', 'summary', 'qty', 'price', 'discount', 'ean', 'reference', 'category_id'])
            ->when(! is_null($unit), fn (Collection $keys) => $keys->push('unit_id'))
            ->when(! is_null($exemptionReason), fn (Collection $keys) => $keys->push('exemption_reason'));

        return ItemData::make([
            'id' => isset($line['product_id']) ? (int) $line['product_id'] : null,
            'name' => $line['name'] ?? null,
            'note' => ($line['summary'] ?? null) ?: null,
            'quantity' => isset($line['qty']) ? $line['qty'] + 0 : null,
            'price' => $this->grossPrice($line),
            'percentageDiscount' => isset($line['discount']) ? $line['discount'] + 0 : null,
            'tax' => $tax,
            'taxExemptionReason' => $exemptionReason,
            'barcode' => ($line['ean'] ?? null) ?: null,
            'reference' => $line['reference'] ?? null,
            'category' => isset($line['category_id']) ? CategoryData::make(['id' => $line['category_id']]) : null,
            'unit' => $unit,
        ])->additional(collect($line)->except($mappedKeys->all())->toArray());
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function lineTax(array $line): ?ItemTax
    {
        $tax = $line['taxes'][0] ?? null;

        if (! is_null($tax)) {
            return $this->resolveItemTax($tax['tax_id'], $tax['vat_type'] ?? null);
        }

        return empty($line['exemption_reason']) ? null : ItemTax::EXEMPT;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function grossPrice(array $line): ?int
    {
        if (! isset($line['price'])) {
            return null;
        }

        $rate = (float) ($line['taxes'][0]['value'] ?? 0);

        return $this->toCents((float) $line['price'] * (1 + $rate / 100));
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function lineUnit(array $line): ?Unit
    {
        if (empty($line['unit_id'])) {
            return null;
        }

        /** @var array<string, mixed> $units */
        $units = $this->getConfig()->get('units', []);

        $unitKey = collect($units)->search(fn (mixed $configured): bool => (int) $configured === (int) $line['unit_id']);

        return $unitKey === false ? null : Unit::tryFrom($unitKey);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillPayments(array $document): void
    {
        if (empty($document['payments'])) {
            return;
        }

        $paymentMethods = (new FindPaymentMethod)->execute()->get();

        /** @var array<int, array<string, mixed>> $payments */
        $payments = $document['payments'];

        $this->data->payments = collect($payments)
            ->map(fn (array $payment): PaymentData => $this->toPayment($payment, $paymentMethods))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $payment
     * @param  Collection<int, PaymentMethodData>  $paymentMethods
     */
    protected function toPayment(array $payment, Collection $paymentMethods): PaymentData
    {
        $paymentMethod = $paymentMethods->firstWhere('id', $payment['payment_method_id'] ?? null);

        return PaymentData::make([
            'method' => $paymentMethod?->type,
            'amount' => $this->toCents((float) ($payment['value'] ?? 0)),
        ])->additional(collect($payment)->except(['value'])->toArray());
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillClient(array $document): void
    {
        if (empty($document['customer_id'])) {
            return;
        }

        $this->data->client = ClientData::make(collect([
            'id' => (string) $document['customer_id'],
            'name' => $document['entity_name'] ?? null,
            'vat' => $document['entity_vat'] ?? null,
            'address' => $document['entity_address'] ?? null,
            'city' => $document['entity_city'] ?? null,
            'postal_code' => $document['entity_zip_code'] ?? null,
            'reference' => $document['entity_number'] ?? null,
        ])->filter()->toArray())->additional(collect($document)->only(['entity_country'])->toArray());
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillNotes(array $document): void
    {
        if (empty($document['notes'])) {
            return;
        }

        $this->data->notes = (string) $document['notes'];
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillDate(array $document): void
    {
        if (empty($document['date'])) {
            return;
        }

        $this->data->date = Carbon::parse($document['date']);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillPercentageDiscount(array $document): void
    {
        if (empty((float) ($document['financial_discount'] ?? 0))) {
            return;
        }

        $this->data->percentageDiscount = $document['financial_discount'] + 0;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillAmountDiscount(array $document): void
    {
        if (! in_array($this->data->type, $this->typesWithAmountDiscount, true)) {
            return;
        }

        if (empty((float) ($document['special_discount'] ?? 0))) {
            return;
        }

        $this->data->amountDiscount = $this->toCents((float) $document['special_discount']);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function fillTransport(array $document): void
    {
        if (empty($document['delivery_departure_address']) && empty($document['delivery_destination_address'])) {
            return;
        }

        $countries = $this->countryCodes($document);

        $this->data->transport = TransportData::make([
            'origin' => $this->toAddress($document, 'delivery_departure', $countries, $document['delivery_datetime'] ?? null),
            'destination' => $this->toAddress($document, 'delivery_destination', $countries),
            'vehicleLicensePlate' => ($document['vehicle_number_plate'] ?? null) ?: null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $document
     * @return Collection<int, uppercase-string>
     */
    protected function countryCodes(array $document): Collection
    {
        if (empty($document['delivery_departure_country']) && empty($document['delivery_destination_country'])) {
            return collect();
        }

        $response = Http::provider()->post('countries/getAll');

        Http::handleUnwantedFailures($response);

        /** @var array<int, array<string, mixed>> $countries */
        $countries = $response->json();

        return collect($countries)->mapWithKeys(fn (array $country): array => [
            (int) $country['country_id'] => Str::upper((string) $country['iso_3166_1']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  Collection<int, uppercase-string>  $countries
     */
    protected function toAddress(array $document, string $prefix, Collection $countries, ?string $dateTime = null): AddressData
    {
        return AddressData::make([
            'address' => ($document["{$prefix}_address"] ?? null) ?: null,
            'city' => ($document["{$prefix}_city"] ?? null) ?: null,
            'postalCode' => ($document["{$prefix}_zip_code"] ?? null) ?: null,
            'country' => $countries->get((int) ($document["{$prefix}_country"] ?? 0)),
            'dateTime' => is_null($dateTime) ? null : Carbon::parse($dateTime),
        ]);
    }
}
