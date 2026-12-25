<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Invoice;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Invoice\ShouldCreateInvoice;
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\CountryData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Data\SettledDocumentData;
use CsarCrr\InvoicingIntegration\Enums\DueDateTerm;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\Property;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Exceptions\Invoice\Items\MissingRelatedDocumentException;
use CsarCrr\InvoicingIntegration\Exceptions\InvoiceRequiresClientVatException;
use CsarCrr\InvoicingIntegration\Exceptions\Invoices\CreditNote\CreditNoteReasonIsMissingException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Vendus\NeedsDateToSetLoadPointException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Moloni\CouldNotFindCustomerByVatException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Moloni\CouldNotGetPaymentMethodIdException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Moloni\CouldNotGetTaxIdException;
use CsarCrr\InvoicingIntegration\Helpers\Properties;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Client\Find as FindClient;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Country\Fetch as FetchCountry;
use CsarCrr\InvoicingIntegration\Provider\Moloni\DocumentSeries\Find as FindDocumentSeries;
use CsarCrr\InvoicingIntegration\Provider\Moloni\DueDate\Find as FindDueDate;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Invoice;
use CsarCrr\InvoicingIntegration\Provider\Moloni\PaymentMethod\Find as FindPaymentMethod;
use CsarCrr\InvoicingIntegration\Provider\Moloni\PaymentReturn\Create as CreatePaymentReturn;
use CsarCrr\InvoicingIntegration\Traits\HasConfig;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Spatie\LaravelData\Optional;

use function collect;
use function is_null;
use function throw_if;

class Create extends Invoice implements ShouldCreateInvoice
{
    use HasConfig;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var array<int, array{payment_method_id: int, date: string, value: float|int}> */
    protected array $refundPayments = [];

    /** @var array<int, InvoiceType> */
    protected array $typesWithoutPayments = [
        InvoiceType::Invoice,
        InvoiceType::Quote,
        InvoiceType::Order,
        InvoiceType::DeliveryNote,
        InvoiceType::OwnAssetsMovementGuide,
    ];

    /** @var array<int, InvoiceType> */
    protected array $typesWithoutExpirationDate = [
        InvoiceType::DeliveryNote,
        InvoiceType::OwnAssetsMovementGuide,
    ];

    /** @var array<int, InvoiceType> */
    protected array $typesWithPercentageDiscount = [
        InvoiceType::Invoice,
        InvoiceType::InvoiceReceipt,
        InvoiceType::InvoiceSimple,
        InvoiceType::CreditNote,
        InvoiceType::Quote,
        InvoiceType::Order,
    ];

    /** @var array<int, InvoiceType> */
    protected array $typesWithMultibancoReference = [
        InvoiceType::Invoice,
        InvoiceType::InvoiceReceipt,
        InvoiceType::InvoiceSimple,
    ];

    public function __construct(protected InvoiceData $invoice)
    {
        $this->data = $invoice;
        $this->payload = collect();
        $this->supportedProperties = Provider::MOLONI->supportedProperties(Property::Invoice);
    }

    public function get(): InvoiceData
    {
        return $this->data;
    }

    /**
     * @throws \Throwable
     */
    public function execute(): self
    {
        $response = Http::provider()->post($this->endpoint(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        $id = (int) ($response->json('document_id') ?? 0);
        $multibancoReference = $this->toMultibancoReference($response->json('mb_reference') ?? [], 'value');

        $response = Http::provider()->post('documents/getOne', ['document_id' => $id]);

        Http::handleUnwantedFailures($response);

        $data = $response->json();

        $total = (float) ($data['net_value'] ?? 0);

        $this->data = InvoiceData::make([
            'id' => $id,
            'sequence' => $this->sequence($data),
            'total' => $this->toCents($total),
            'totalNet' => $this->toCents($total - (float) ($data['taxes_value'] ?? 0)),
            'atcud' => $this->atcud($data),
            'output' => $this->data->output,
            'items' => $this->data->items,
            'payments' => $this->data->payments,
            'type' => $this->data->type,
            'percentageDiscount' => $this->data->percentageDiscount,
            'amountDiscount' => $this->data->amountDiscount,
            'date' => $this->data->date,
            'settledDocuments' => $this->data->settledDocuments,
            'reference' => $this->data->reference,
            'documentSeriesId' => $this->data->documentSeriesId,
            'multibancoReference' => $multibancoReference ?? $this->data->multibancoReference,
        ]);

        $this->fillAdditionalProperties($data);

        $this->createPaymentReturn($id);

        return $this;
    }

    protected function createPaymentReturn(int $creditNoteId): void
    {
        if ($this->refundPayments === []) {
            return;
        }

        $id = (new CreatePaymentReturn([
            'date' => $this->payload->get('date'),
            'document_set_id' => $this->payload->get('document_set_id'),
            'customer_id' => $this->payload->get('customer_id'),
            'net_value' => $this->documentTotal(),
            'associated_documents' => [['associated_id' => $creditNoteId, 'value' => $this->documentTotal()]],
            'payments' => $this->refundPayments,
            'status' => 1,
        ]))->execute()->getId();

        $this->data->additional(['payment_return_id' => $id]);
    }

    /**
     * @return Collection<string, mixed>
     *
     * @throws \Throwable
     */
    public function getPayload(): Collection
    {
        $this->buildDocument();
        $this->buildReference();
        $this->buildPercentageDiscount();
        $this->buildAmountDiscount();
        $this->buildMultibancoReference();
        $this->buildClient();
        $this->buildItems();
        $this->buildPayments();
        $this->buildTransport();
        $this->buildDueDate();
        $this->buildNotes();
        $this->buildCreditNoteReason();
        $this->buildRelatedDocument();

        return $this->payload;
    }

    protected function endpoint(): string
    {
        return match ($this->data->type) {
            null => 'documents/insert',
            InvoiceType::Invoice => 'invoices/insert',
            InvoiceType::InvoiceReceipt => 'invoiceReceipts/insert',
            InvoiceType::InvoiceSimple => 'simplifiedInvoices/insert',
            InvoiceType::Receipt => 'receipts/insert',
            InvoiceType::Transport => 'billsOfLading/insert',
            InvoiceType::CreditNote => 'creditNotes/insert',
            InvoiceType::Quote => 'estimates/insert',
            InvoiceType::Order => 'purchaseOrder/insert',
            InvoiceType::DeliveryNote => 'deliveryNotes/insert',
            InvoiceType::OwnAssetsMovementGuide => 'ownAssetsMovementGuides/insert',
        };
    }

    protected function buildDocument(): void
    {
        $date = $this->data->date?->toDateString() ?? $this->data->getAdditionalData()['date'] ?? Carbon::now()->toDateString();

        $this->payload->put('date', $date);
        $this->payload->put('document_set_id', $this->documentSeriesId());
        $this->payload->put('status', $this->draft ? 0 : 1);
    }

    protected function documentSeriesId(): int
    {
        return $this->data->documentSeriesId ?? (new FindDocumentSeries)->execute()->getDefaultId();
    }

    protected function buildReference(): void
    {
        if (is_null($this->data->reference) || $this->data->type === InvoiceType::Receipt) {
            return;
        }

        $this->payload->put('your_reference', $this->data->reference);
    }

    protected function buildPercentageDiscount(): void
    {
        if (is_null($this->data->percentageDiscount)) {
            return;
        }

        if (! is_null($this->data->type) && ! in_array($this->data->type, $this->typesWithPercentageDiscount, true)) {
            return;
        }

        $this->payload->put('financial_discount', $this->data->percentageDiscount);
    }

    protected function buildAmountDiscount(): void
    {
        if (is_null($this->data->amountDiscount)) {
            return;
        }

        if (! is_null($this->data->type) && ! in_array($this->data->type, $this->typesWithAmountDiscount, true)) {
            return;
        }

        $this->payload->put('special_discount', $this->data->amountDiscount / 100);
    }

    protected function buildMultibancoReference(): void
    {
        $multibancoReference = $this->data->multibancoReference;

        if (is_null($multibancoReference) || ! is_null($multibancoReference->reference)) {
            return;
        }

        if (! is_null($this->data->type) && ! in_array($this->data->type, $this->typesWithMultibancoReference, true)) {
            return;
        }

        $this->payload->put('generate_mb_reference', 1);
    }

    /**
     * @throws InvoiceRequiresClientVatException|CouldNotFindCustomerByVatException|\Throwable
     */
    protected function buildClient(): void
    {
        $client = $this->data->client;

        $this->payload->put('customer_id', (int) $this->getConfig()->get('no_vat_client_id'));

        if (! ($client instanceof ClientData)) {
            return;
        }

        throw_if(Properties::isNotValid($client->vat), InvoiceRequiresClientVatException::class);

        if (is_string($client->id)) {
            $this->payload->put('customer_id', (int) $client->id);

            return;
        }

        /** @var string|int $vat */
        $vat = $client->vat;

        $client = (new FindClient(ClientData::from(['vat' => $vat])))
            ->execute()
            ->get()
            ->first(fn (ClientData $found) => ! ($found->vat instanceof Optional) && (string) $found->vat === (string) $vat);

        throw_if(is_null($client), CouldNotFindCustomerByVatException::class);

        /** @var string $id */
        $id = $client->id;

        $this->payload->put('customer_id', (int) $id);
    }

    /**
     * @throws MissingRelatedDocumentException
     * @throws CouldNotGetTaxIdException
     * @throws \Throwable
     */
    protected function buildItems(): void
    {
        if ($this->data->type === InvoiceType::Receipt) {
            return;
        }

        throw_if(
            ! ($this->data->items instanceof Collection),
            Exception::class, 'Invoice items not set.'
        );

        $products = $this->data->items->map(fn (ItemData $item): array => $this->product($item));

        if ($products->isEmpty()) {
            return;
        }

        $this->payload->put('products', $products->values()->toArray());
    }

    /**
     * @return array<string, mixed>
     *
     * @throws MissingRelatedDocumentException
     * @throws CouldNotGetTaxIdException
     * @throws \Throwable
     */
    protected function product(ItemData $item): array
    {
        $tax = $this->taxConfig($item);

        $product = [
            'product_id' => (int) $item->id,
            'name' => (string) $item->name,
            'qty' => $item->quantity ?? 1,
            'price' => $this->unitPriceWithoutTax($item, $tax),
        ];

        if ($item->note) {
            $product['summary'] = $item->note;
        }

        if ($item->percentageDiscount) {
            $product['discount'] = $item->percentageDiscount;
        }

        if (! is_null($tax)) {
            $product['taxes'] = [[
                'tax_id' => $tax['id'],
                'value' => $tax['rate'],
                'order' => 0,
                'cumulative' => 0,
            ]];
        }

        if ($item->taxExemptionReason) {
            $product['exemption_reason'] = $item->taxExemptionReason;
        }

        if ($this->data->type === InvoiceType::CreditNote) {
            throw_if(! $item->relatedDocument, MissingRelatedDocumentException::class);

            $product['related_id'] = $item->relatedDocument->row;
        }

        return $product;
    }

    /**
     * @param  array{id: int, rate: float}|null  $tax
     */
    protected function unitPriceWithoutTax(ItemData $item, ?array $tax): float
    {
        $priceWithTax = ($item->price ?? 0) / 100;
        $taxMultiplier = 1 + ($tax['rate'] ?? 0) / 100;

        return round($priceWithTax / $taxMultiplier, 4);
    }

    /**
     * @return array{id: int, rate: float}|null
     *
     * @throws CouldNotGetTaxIdException
     */
    protected function taxConfig(ItemData $item): ?array
    {
        if (! $item->tax || $item->tax === ItemTax::EXEMPT) {
            return null;
        }

        $tax = $this->getConfig()->get('taxes')[$item->tax->value] ?? null;

        throw_if(empty($tax['id']), CouldNotGetTaxIdException::class);

        return [
            'id' => (int) $tax['id'],
            'rate' => (float) ($tax['rate'] ?? 0),
        ];
    }

    /**
     * @throws CouldNotGetPaymentMethodIdException
     * @throws Exception|\Throwable
     */
    protected function buildPayments(): void
    {
        if (in_array($this->data->type, $this->typesWithoutPayments, true)) {
            return;
        }

        if ($this->data->type === InvoiceType::CreditNote && $this->draft) {
            return;
        }

        if (! ($this->data->payments instanceof Collection)) {
            return;
        }

        $paymentMethods = (new FindPaymentMethod)->execute()->get();

        $payments = $this->data->payments->map(function (PaymentData $payment) use ($paymentMethods): array {
            $method = $payment->method;

            throw_if(! $method, Exception::class, 'Payment method not configured.');

            $id = $paymentMethods->firstWhere('type', $method)?->id;

            throw_if(is_null($id), CouldNotGetPaymentMethodIdException::class);

            return [
                'payment_method_id' => (int) $id,
                'date' => $payment->getAdditionalData()['date'] ?? Carbon::now()->toDateString(),
                'value' => ($payment->amount ?? 0) / 100,
            ];
        });

        if ($this->data->type === InvoiceType::CreditNote) {
            $this->refundPayments = $payments->values()->toArray();

            return;
        }

        $this->payload->put('payments', $payments->values()->toArray());

        if ($this->data->type === InvoiceType::Receipt) {
            $this->payload->put('net_value', $this->documentTotal());
        }
    }

    /**
     * @throws Exception
     * @throws NeedsDateToSetLoadPointException
     * @throws \Throwable
     */
    protected function buildTransport(): void
    {
        $transport = $this->data->transport;

        if ($this->data->type === InvoiceType::Receipt) {
            return;
        }

        if ($transport instanceof Optional) {
            return;
        }

        if ($this->data->client instanceof Optional) {
            throw new Exception('Client information is required when transport details are provided.');
        }

        throw_if(is_null($transport->origin->dateTime), NeedsDateToSetLoadPointException::class);

        $delivery = collect([
            'delivery_datetime' => $transport->origin->dateTime->toDateTimeString(),
            'delivery_departure_address' => $transport->origin->address,
            'delivery_departure_city' => $transport->origin->city,
            'delivery_departure_zip_code' => $transport->origin->postalCode,
            'delivery_destination_address' => $transport->destination->address,
            'delivery_destination_city' => $transport->destination->city,
            'delivery_destination_zip_code' => $transport->destination->postalCode,
            'vehicle_number_plate' => $transport->vehicleLicensePlate,
        ])->filter(fn (mixed $value) => Properties::isValid($value));

        $countries = collect([
            'delivery_departure_country' => $transport->origin->country,
            'delivery_destination_country' => $transport->destination->country,
        ])
            ->filter(fn (?string $iso) => ! is_null($iso))
            ->map(fn (string $iso) => (new FetchCountry(CountryData::from(['iso' => $iso])))->execute()->get()->id);

        $this->payload = $this->payload->merge($delivery)->merge($countries);
    }

    /**
     * @throws \Throwable
     */
    protected function buildDueDate(): void
    {
        if (in_array($this->data->type, $this->typesWithoutExpirationDate, true)) {
            return;
        }

        if ($this->data->type !== InvoiceType::Receipt) {
            $this->payload->put('expiration_date', $this->data->getAdditionalData()['expiration_date'] ?? $this->issueDate()->toDateString());
        }

        if (! ($this->data->dueDate instanceof DueDateTerm)) {
            return;
        }

        $this->payload->put('expiration_date', $this->issueDate()->addDays($this->data->dueDate->value)->toDateString());

        $maturityDateId = (new FindDueDate)->execute()->closestTo($this->data->dueDate);

        if (! is_null($maturityDateId)) {
            $this->payload->put('maturity_date_id', $maturityDateId);
        }
    }

    protected function buildNotes(): void
    {
        if (Properties::isNotValid($this->data->notes)) {
            return;
        }

        $this->payload->put('notes', $this->data->notes);
    }

    /**
     * @throws CreditNoteReasonIsMissingException
     * @throws \Throwable
     */
    protected function buildCreditNoteReason(): void
    {
        if ($this->data->type !== InvoiceType::CreditNote) {
            return;
        }

        throw_if(
            is_null($this->data->creditNoteReason),
            CreditNoteReasonIsMissingException::class
        );

        $this->payload->put('notes', $this->data->creditNoteReason);
    }

    protected function buildRelatedDocument(): void
    {
        if ($this->data->type === InvoiceType::CreditNote) {
            $this->payload->put('associated_documents', $this->creditedDocuments());

            return;
        }

        if ($this->data->type !== InvoiceType::Receipt) {
            return;
        }

        $documents = [...$this->relatedReceiptDocuments(), ...$this->settledReceiptDocuments()];

        if ($documents === []) {
            return;
        }

        $this->payload->put('associated_documents', $documents);
    }

    /**
     * @return array<int, array{associated_id: int, value: float}>
     */
    protected function relatedReceiptDocuments(): array
    {
        $relatedDocument = is_string($this->data->relatedDocument) ? (int) $this->data->relatedDocument : 0;

        if (! $relatedDocument) {
            return [];
        }

        return [[
            'associated_id' => $relatedDocument,
            'value' => $this->documentTotal(),
        ]];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function settledReceiptDocuments(): array
    {
        if (is_null($this->data->settledDocuments)) {
            return [];
        }

        return $this->data->settledDocuments
            ->map(fn (SettledDocumentData $document): array => $this->settledDocument($document))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function settledDocument(SettledDocumentData $document): array
    {
        $associated = ['associated_id' => (int) $document->documentId];
        $value = $document->getAdditionalData()['value'] ?? null;

        if (is_null($value)) {
            return $associated;
        }

        return $associated + ['value' => $value];
    }

    /**
     * @return array<int, array{associated_id: int, value: float}>
     */
    protected function creditedDocuments(): array
    {
        /** @var Collection<int, ItemData> $items */
        $items = $this->data->items;

        return $items
            ->groupBy(fn (ItemData $item): int => (int) $item->relatedDocument?->documentId)
            ->map(fn (Collection $items, int $documentId): array => [
                'associated_id' => $documentId,
                'value' => $this->discountedTotal($items),
            ])
            ->values()
            ->toArray();
    }

    /**
     * @param  Collection<int, ItemData>  $items
     */
    protected function discountedTotal(Collection $items): float
    {
        return $this->itemsTotal($items) * (1 - ($this->data->percentageDiscount ?? 0) / 100);
    }

    protected function documentTotal(): float
    {
        if ($this->data->payments instanceof Collection) {
            return (float) $this->data->payments->sum('amount') / 100;
        }

        return 0.0;
    }

    /**
     * @param  Collection<int, ItemData>  $items
     */
    protected function itemsTotal(Collection $items): float
    {
        return (float) $items->sum(
            fn (ItemData $item): float => ($item->price ?? 0) / 100 * ($item->quantity ?? 1) * (1 - ($item->percentageDiscount ?? 0) / 100)
        );
    }
}
