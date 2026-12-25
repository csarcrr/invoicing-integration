<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Invoice;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Invoice\ShouldCreateInvoice;
use CsarCrr\InvoicingIntegration\Data\ClientData;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\ItemData;
use CsarCrr\InvoicingIntegration\Data\OutputData;
use CsarCrr\InvoicingIntegration\Data\PaymentData;
use CsarCrr\InvoicingIntegration\Data\SettledDocumentData;
use CsarCrr\InvoicingIntegration\Enums\DueDateTerm;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Enums\ItemType;
use CsarCrr\InvoicingIntegration\Enums\Property;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Exceptions\Invoice\Items\MissingRelatedDocumentException;
use CsarCrr\InvoicingIntegration\Exceptions\InvoiceRequiresClientVatException;
use CsarCrr\InvoicingIntegration\Exceptions\Invoices\CreditNote\CreditNoteReasonIsMissingException;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\Vendus\NeedsDateToSetLoadPointException;
use CsarCrr\InvoicingIntegration\Helpers\Properties;
use CsarCrr\InvoicingIntegration\Provider\Invoice;
use CsarCrr\InvoicingIntegration\Traits\HasConfig;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Spatie\LaravelData\Optional;

use function collect;

/**
 * Handles invoice creation against the Vendus API.
 */
class Create extends Invoice implements ShouldCreateInvoice
{
    use HasConfig;

    /**
     * @var Collection<string, mixed>
     */
    protected Collection $payload;

    public function __construct(protected InvoiceData $invoice)
    {
        $this->data = $invoice;

        $this->payload = collect();

        $this->supportedProperties = Provider::VENDUS->supportedProperties(Property::Invoice);
    }

    public function get(): InvoiceData
    {
        return $this->data;
    }

    /**
     * @throws \Throwable
     * @throws \Exception
     * @throws MissingRelatedDocumentException
     * @throws NeedsDateToSetLoadPointException
     */
    public function execute(): self
    {
        $response = Http::provider()->post('documents', $this->getPayload());

        Http::handleUnwantedFailures($response);

        $data = $response->json();

        $output = OutputData::make([
            'format' => $this->data->output->format->value,
            'content' => $data['output'] ?? null,
            'fileName' => $data['number'] ?? null,
        ]);

        $this->data = InvoiceData::make([
            'id' => (int) ($data['id'] ?? 0),
            'sequence' => (string) ($data['number'] ?? ''),
            'total' => (int) ((float) ($data['amount_gross'] ?? 0) * 100),
            'totalNet' => (int) ((float) ($data['amount_net'] ?? 0) * 100),
            'atcud' => $this->atcud($data),
            'output' => $output,
            'items' => $this->data->items,
            'payments' => $this->data->payments,
            'type' => $this->data->type,
            'percentageDiscount' => $this->data->percentageDiscount,
            'amountDiscount' => $this->data->amountDiscount,
            'date' => $this->data->date,
            'settledDocuments' => $this->data->settledDocuments,
            'reference' => $this->data->reference,
            'documentSeriesId' => $this->data->documentSeriesId,
            'multibancoReference' => $this->toMultibancoReference($data['multibanco'] ?? [], 'amount') ?? $this->data->multibancoReference,
        ]);

        $this->fillAdditionalProperties($data);

        return $this;
    }

    /**
     * Find the payload to send to the provider
     *
     * @return Collection<string, mixed>
     *
     * @throws MissingRelatedDocumentException
     * @throws NeedsDateToSetLoadPointException
     * @throws \Exception
     * @throws \Throwable
     */
    public function getPayload(): Collection
    {
        $this->buildType();
        $this->buildClient();
        $this->buildItems();
        $this->buildPayments();
        $this->buildTransport();
        $this->buildOutput();
        $this->buildDueDate();
        $this->buildNotes();
        $this->buildCreditNoteReason();
        $this->buildRelatedDocument();
        $this->buildSettledDocuments();
        $this->buildDate();
        $this->buildDiscounts();
        $this->buildReference();
        $this->buildDocumentSeries();
        $this->buildMultibancoGateway();
        $this->buildOwnMultibancoReference();
        $this->buildMode();

        return $this->payload;
    }

    protected function buildType(): void
    {
        if (is_null($this->data->type)) {
            return;
        }

        $this->payload->put('type', $this->data->type->value);
    }

    protected function buildMode(): void
    {
        $mode = $this->getConfig()->get('mode');

        if (Properties::isNotValid($mode)) {
            return;
        }

        $this->payload->put('mode', $mode);
    }

    protected function buildDueDate(): void
    {
        if (! ($this->data->dueDate instanceof DueDateTerm)) {
            return;
        }

        $this->payload->put('date_due', $this->issueDate()->addDays($this->data->dueDate->value)->toDateString());
    }

    protected function buildOutput(): void
    {
        $this->payload->put('output', $this->data->output->format->vendus());
    }

    /**
     * @throws Exception
     * @throws NeedsDateToSetLoadPointException
     */
    protected function buildTransport(): void
    {
        if ($this->data->transport instanceof Optional) {
            return;
        }

        if ($this->data->client instanceof Optional) {
            throw new Exception('Client information is required when transport details are provided.');
        }

        throw_if(is_null($this->data->transport->origin->dateTime), NeedsDateToSetLoadPointException::class);

        $data = [];

        $data['loadpoint'] = [
            'date' => $this->data->transport->origin->dateTime->toDateString(),
            'time' => $this->data->transport->origin->dateTime->format('H:i'),
            'address' => $this->data->transport->origin->address,
            'postalcode' => $this->data->transport->origin->postalCode,
            'city' => $this->data->transport->origin->city,
        ];

        if (! is_null($this->data->transport->origin->country)) {
            $data['loadpoint']['country'] = $this->data->transport->origin->country;
        }

        $landpointData = [
            'address' => $this->data->transport->destination->address,
            'postalcode' => $this->data->transport->destination->postalCode,
            'city' => $this->data->transport->destination->city,
        ];

        if (! is_null($this->data->transport->destination->country)) {
            $landpointData['country'] = $this->data->transport->destination->country;
        }

        if ($this->data->transport->destination->dateTime) {
            $landpointData['date'] = $this->data->transport->destination->dateTime->toDateString();
            $landpointData['time'] = $this->data->transport->destination->dateTime->format('H:i');
        }

        $data['landpoint'] = $landpointData;

        if ($this->data->transport->vehicleLicensePlate) {
            $data['vehicle_id'] = $this->data->transport->vehicleLicensePlate;
        }

        $this->payload->put('movement_of_goods', $data);
    }

    protected function buildNotes(): void
    {
        if (! $this->data->notes) {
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
        if (! is_string($this->data->relatedDocument) || $this->data->type === InvoiceType::CreditNote) {
            return;
        }

        if ($this->data->type === InvoiceType::Receipt) {
            $this->payload->put('invoices', [['document_number' => $this->data->relatedDocument]]);

            return;
        }

        if (! (int) $this->data->relatedDocument) {
            return;
        }

        $this->payload->put('related_document_id', $this->data->relatedDocument);
    }

    protected function buildSettledDocuments(): void
    {
        if (is_null($this->data->settledDocuments) || $this->data->settledDocuments->isEmpty()) {
            return;
        }

        $settled = $this->data->settledDocuments
            ->map(fn (SettledDocumentData $document): array => ['document_number' => $document->documentId])
            ->values()
            ->all();

        $this->payload->put('invoices', [...$this->payload->get('invoices', []), ...$settled]);
    }

    protected function buildDate(): void
    {
        if (is_null($this->data->date)) {
            return;
        }

        $this->payload->put('date', $this->data->date->toDateString());
    }

    protected function buildDiscounts(): void
    {
        if (! is_null($this->data->percentageDiscount)) {
            $this->payload->put('discount_percentage', $this->data->percentageDiscount);
        }

        if (! is_null($this->data->amountDiscount)) {
            $this->payload->put('discount_amount', $this->data->amountDiscount / 100);
        }
    }

    protected function buildReference(): void
    {
        if (is_null($this->data->reference)) {
            return;
        }

        $this->payload->put('external_reference', $this->data->reference);
    }

    protected function buildDocumentSeries(): void
    {
        if (is_null($this->data->documentSeriesId)) {
            return;
        }

        $this->payload->put('register_id', $this->data->documentSeriesId);
    }

    protected function buildMultibancoGateway(): void
    {
        $gateway = $this->data->multibancoReference?->gateway;

        if (is_null($gateway)) {
            return;
        }

        $this->payload->put($gateway->value, 'yes');
    }

    protected function buildOwnMultibancoReference(): void
    {
        $multibancoReference = $this->data->multibancoReference;

        if (is_null($multibancoReference?->reference)) {
            return;
        }

        $multibanco = collect([
            'entity' => $multibancoReference->entity,
            'reference' => $multibancoReference->reference,
            'amount' => is_null($multibancoReference->amount) ? null : $multibancoReference->amount / 100,
        ])->reject(fn (mixed $value): bool => is_null($value))->all();

        $this->payload->put('multibanco', $multibanco);
    }

    /**
     * @throws Exception
     */
    protected function buildPayments(): void
    {
        if (($this->data->payments instanceof Collection) === false) {
            return;
        }

        $payments = $this->data->payments->map(function (PaymentData $payment) {
            $method = $payment->method;

            throw_if(! $method, Exception::class, 'Payment method not configured.');

            $id = $this->getConfig()->get('payments')[$method->value] ?? null;

            throw_if(! $id, Exception::class, 'Payment method not configured.');

            return [
                'amount' => (float) (($payment->amount ?? 0) / 100),
                'id' => $id,
            ];
        });

        $this->payload->put('payments', $payments);
    }

    /**
     * @throws MissingRelatedDocumentException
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

        /** @var Collection<int, array<string, mixed>> $items */
        $items = $this->data->items->map(function (ItemData $item): array {
            $data = [];

            if ($item->reference) {
                $data['reference'] = $item->reference;
            }

            if ($item->id) {
                $data['id'] = $item->id;
            }

            if ($item->name) {
                $data['title'] = $item->name;
            }

            if ($item->price) {
                $data['gross_price'] = $item->price / 100;
            }

            $data['qty'] = $item->quantity ?? 1;

            if ($item->note) {
                $data['text'] = $item->note;
            }

            $data['type_id'] = ($item->type ?? ItemType::Product)->vendus();

            if ($item->percentageDiscount) {
                $data['discount_percentage'] = $item->percentageDiscount;
            }

            if ($item->amountDiscount) {
                $data['discount_amount'] = $item->amountDiscount / 100;
            }

            if ($item->tax) {
                $data['tax_id'] = $item->tax->vendus();
            }

            if ($item->taxExemptionReason) {
                $data['tax_exemption'] = $item->taxExemptionReason;

                if ($item->taxExemptionLaw) {
                    $data['tax_exemption_law'] = $item->taxExemptionLaw;
                }
            }

            if ($this->data->type === InvoiceType::CreditNote) {
                throw_if(
                    ! $item->relatedDocument,
                    MissingRelatedDocumentException::class
                );

                $data['reference_document'] = [
                    'document_number' => $item->relatedDocument->documentId,
                    'document_row' => $item->relatedDocument->row,
                ];
            }

            return $data;
        });

        if ($items->isEmpty()) {
            return;
        }

        $this->payload->put('items', $items);
    }

    /**
     * @throws InvoiceRequiresClientVatException|\Throwable
     */
    protected function buildClient(): void
    {
        $client = $this->data->client;

        if (! ($client instanceof ClientData)) {
            return;
        }

        throw_if(Properties::isNotValid($client->vat), InvoiceRequiresClientVatException::class);

        $data = collect($client->toArray())
            ->only(['id', 'name', 'email', 'country', 'city', 'address', 'phone', 'notes', 'website'])
            ->all();

        if (! ($client->reference instanceof Optional)) {
            $data['external_reference'] = $client->reference;
        }

        $data['fiscal_id'] = $client->vat;
        $data['irs_retention'] = $this->booleanFlag($client->irsRetention);
        $data['send_email'] = $this->booleanFlag($client->emailNotification);

        if (Properties::isValid($client->postalCode)) {
            $data['postalcode'] = $client->postalCode;
        }

        $this->payload->put('client', $data);
    }

    private function booleanFlag(Optional|bool|null $value): string
    {
        if (! is_bool($value)) {
            return 'no';
        }

        return $value ? 'yes' : 'no';
    }
}
