<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Data;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\DataNeedsValidation;
use CsarCrr\InvoicingIntegration\Enums\DueDateTerm;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Traits\HasMakeValidation;
use CsarCrr\InvoicingIntegration\Traits\HidesAdditionalData;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class InvoiceData extends Data implements DataNeedsValidation
{
    use HasMakeValidation;
    use HidesAdditionalData;

    public function __construct(
        public Optional|int $id,
        public Optional|string $sequence,
        public Optional|int $total,
        public Optional|int $totalNet,

        /** @var Collection<int, ItemData> */
        public Optional|Collection $items,
        /** @var Collection<int, PaymentData> */
        public Optional|Collection $payments,

        public Optional|ClientData $client,
        public Optional|TransportData $transport,

        public Optional|null|string $creditNoteReason = null,
        public Optional|null|string $relatedDocument = null,
        public ?OutputData $output = null,
        public Optional|null|string $notes = null,
        public Optional|null|DueDateTerm $dueDate = null,
        public ?InvoiceType $type = null,
        public Optional|null|string $atcud = null,

        public null|int|float $percentageDiscount = null,
        public ?int $amountDiscount = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public ?Carbon $date = null,
        /** @var Collection<int, SettledDocumentData>|null */
        public ?Collection $settledDocuments = null,
        public ?string $reference = null,
        public ?int $documentSeriesId = null,
        public ?MultibancoReferenceData $multibancoReference = null,
    ) {
        if (is_null($this->output)) {
            $this->output = OutputData::make([]);
        }
    }
}
