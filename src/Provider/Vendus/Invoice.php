<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\AddressData;
use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Data\TransportData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Provider\Invoice as BaseInvoice;
use Illuminate\Support\Collection;

use function collect;

abstract class Invoice extends BaseInvoice
{
    use ParsesClientData;
    use ParsesItemType;
    use WrapsSingleEntries;

    /**
     * @param  array<string, mixed>  $document
     */
    protected function toInvoiceData(array $document): InvoiceData
    {
        $totals = [
            'id' => (int) $document['id'],
            'sequence' => (string) $document['number'],
            'total' => $this->toCents((float) $document['amount_gross']),
            'totalNet' => $this->toCents((float) $document['amount_net']),
            'atcud' => $this->atcud($document),
            'type' => InvoiceType::tryFrom($document['type'] ?? ''),
        ];
        $details = $this->toDocumentDetails($document);
        $additional = collect($document)->except($this->supportedProperties)->toArray();

        return InvoiceData::make($totals + $details)->additional($additional);
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    protected function toDocumentDetails(array $document): array
    {
        $discounts = $this->firstEntry($document['discounts'] ?? null);

        return collect([
            'date' => ($document['date'] ?? null) ?: null,
            'notes' => ($document['observations'] ?? null) ?: null,
            'reference' => ($document['external_reference'] ?? null) ?: null,
            'documentSeriesId' => empty($document['register_id']) ? null : (int) $document['register_id'],
            'percentageDiscount' => $this->toNonZeroNumber($discounts['percentage'] ?? null),
            'amountDiscount' => $this->toNonZeroCents($discounts['amount'] ?? null),
            'items' => $this->toItems($document['items'] ?? []),
            'payments' => $this->toPayments($document['payments'] ?? []),
            'client' => $this->toDocumentClient($document['client'] ?? []),
            'multibancoReference' => $this->toMultibancoReference($document['multibanco'] ?? [], 'amount'),
            'transport' => $this->toTransport($document['movement_of_goods'] ?? []),
        ])->reject(fn (mixed $value): bool => is_null($value))->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function firstEntry(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        if (array_is_list($value)) {
            return $value[0] ?? [];
        }

        return $value;
    }

    protected function toNonZeroNumber(mixed $value): int|float|null
    {
        if (! is_numeric($value) || (float) $value === 0.0) {
            return null;
        }

        return $value + 0;
    }

    protected function toNonZeroCents(mixed $value): ?int
    {
        $amount = $this->toNonZeroNumber($value);

        if (is_null($amount)) {
            return null;
        }

        return $this->toCents((float) $amount);
    }

    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $items
     * @return Collection<int, ItemData>|null
     */
    protected function toItems(array $items): ?Collection
    {
        if (empty($items)) {
            return null;
        }

        $entries = $this->toEntries($items);

        return collect($entries)->map(fn (array $item): ItemData => $this->toLineItem($item))->values();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    protected function toLineItem(array $item): ItemData
    {
        $amounts = $this->firstEntry($item['amounts'] ?? null);
        $discounts = $this->firstEntry($item['discounts'] ?? null);
        $categoryId = $item['category_id'] ?? null;
        $quantity = $this->toNonZeroNumber($item['qty'] ?? null);
        $mappedKeys = ['id', 'type_id', 'title', 'reference', 'text', 'category_id'];
        $additional = collect($item)->except(is_null($quantity) ? $mappedKeys : [...$mappedKeys, 'qty'])->toArray();

        return ItemData::make([
            'id' => empty($item['id']) ? null : (int) $item['id'],
            'name' => $item['title'] ?? null,
            'reference' => $item['reference'] ?? null,
            'note' => ($item['text'] ?? null) ?: null,
            'quantity' => $quantity,
            'type' => $this->toItemType($item['type_id'] ?? null),
            'price' => isset($amounts['gross_unit']) ? $this->toCents((float) $amounts['gross_unit']) : null,
            'percentageDiscount' => $this->toNonZeroNumber($discounts['percentage'] ?? null),
            'amountDiscount' => $this->toNonZeroCents($discounts['amount'] ?? null),
            'category' => empty($categoryId) ? null : CategoryData::make(['id' => (int) $categoryId]),
            ...$this->toLineTax($item['tax'] ?? []),
        ])->additional($additional);
    }

    /**
     * @param  array<string, mixed>  $tax
     * @return array{tax: ItemTax|null, taxExemptionReason: string|null, taxExemptionLaw: string|null}
     */
    protected function toLineTax(array $tax): array
    {
        $itemTax = ItemTax::tryFrom($tax['id'] ?? '');
        $reason = $itemTax === ItemTax::EXEMPT ? (($tax['exemption'] ?? '') ?: null) : null;
        $law = $reason ? (($tax['exemption_law'] ?? '') ?: null) : null;

        return ['tax' => $itemTax, 'taxExemptionReason' => $reason, 'taxExemptionLaw' => $law];
    }

    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $payments
     * @return Collection<int, PaymentData>|null
     */
    protected function toPayments(array $payments): ?Collection
    {
        if (empty($payments)) {
            return null;
        }

        $entries = $this->toEntries($payments);

        return collect($entries)->map(fn (array $payment): PaymentData => $this->toPaymentData($payment))->values();
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    protected function toPaymentData(array $payment): PaymentData
    {
        $method = $this->toPaymentMethod($payment['id'] ?? null);
        $additional = collect($payment)->except(is_null($method) ? ['amount'] : ['id', 'amount'])->toArray();

        return PaymentData::make([
            'method' => $method,
            'amount' => isset($payment['amount']) ? $this->toCents((float) $payment['amount']) : null,
        ])->additional($additional);
    }

    protected function toPaymentMethod(mixed $paymentId): ?PaymentMethod
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $client
     */
    protected function toDocumentClient(array $client): ?ClientData
    {
        if (empty($client)) {
            return null;
        }

        $additional = collect($client)
            ->except(['id', 'name', 'fiscal_id', 'address', 'postalcode', 'city', 'country', 'email', 'external_reference'])
            ->toArray();

        return $this->toClientData($client)->additional($additional);
    }

    /**
     * @param  array<string, mixed>  $movement
     */
    protected function toTransport(array $movement): ?TransportData
    {
        $loadpoint = $this->firstEntry($movement['loadpoint'] ?? null);
        $landpoint = $this->firstEntry($movement['landpoint'] ?? null);

        if (empty($loadpoint) || empty($landpoint)) {
            return null;
        }

        $additional = collect($movement)->except(['loadpoint', 'landpoint', 'licence_plate'])->toArray();

        return TransportData::make([
            'origin' => $this->toAddress($loadpoint),
            'destination' => $this->toAddress($landpoint),
            'vehicleLicensePlate' => ($movement['licence_plate'] ?? null) ?: null,
        ])->additional($additional);
    }

    /**
     * @param  array<string, mixed>  $point
     */
    protected function toAddress(array $point): AddressData
    {
        $additional = collect($point)->except(['date', 'time', 'address', 'postalcode', 'city', 'country'])->toArray();
        $dateTime = empty($point['date']) ? null : Carbon::parse(trim($point['date'].' '.($point['time'] ?? '')));

        return AddressData::make([
            'address' => ($point['address'] ?? null) ?: null,
            'city' => ($point['city'] ?? null) ?: null,
            'postalCode' => ($point['postalcode'] ?? null) ?: null,
            'country' => ($point['country'] ?? null) ?: null,
            'dateTime' => $dateTime,
        ])->additional($additional);
    }
}
