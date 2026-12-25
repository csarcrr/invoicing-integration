<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Data;

use CsarCrr\InvoicingIntegration\Contracts\DataNeedsValidation;
use CsarCrr\InvoicingIntegration\Contracts\ShouldBeUnit;
use CsarCrr\InvoicingIntegration\Enums\ItemType;
use CsarCrr\InvoicingIntegration\Enums\StockCategory;
use CsarCrr\InvoicingIntegration\Enums\Tax\ItemTax;
use CsarCrr\InvoicingIntegration\Exceptions\Invoice\Items\ExemptionCanOnlyBeUsedWithExemptTaxException;
use CsarCrr\InvoicingIntegration\Exceptions\Invoice\Items\ExemptionLawCanOnlyBeUsedWithExemptionException;
use CsarCrr\InvoicingIntegration\Exceptions\Items\UnsupportedQuantityException;
use CsarCrr\InvoicingIntegration\Traits\HasMakeValidation;
use CsarCrr\InvoicingIntegration\Traits\HidesAdditionalData;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class ItemData extends Data implements DataNeedsValidation
{
    use HasMakeValidation;
    use HidesAdditionalData;

    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?int $price = null,
        public null|int|float $percentageDiscount = null,
        public ?int $amountDiscount = null,
        public ?string $note = null,
        public ?string $barcode = null,

        public mixed $reference = null,
        public null|int|float $quantity = null,

        public ?ItemTax $tax = null,
        public ?string $taxExemptionReason = null,
        public ?string $taxExemptionLaw = null,

        public ?ItemType $type = null,
        public ?RelatedDocumentReferenceData $relatedDocument = null,
        public ?CategoryData $category = null,
        public ?ShouldBeUnit $unit = null,

        public ?bool $controlStock = null,
        public ?bool $enabled = null,
        /** @var Collection<int, ItemStockData>|null */
        public ?Collection $stock = null,
        public ?StockCategory $stockCategory = null,
        public null|int|float $minimumStock = null,
        /** @var Collection<int, ItemSupplierData>|null */
        public ?Collection $suppliers = null,
    ) {
        $this->ensureValidQuantity();
        $this->ensureTaxExemptionConsistency();
        $this->ensureExemptionLawConsistency();
    }

    protected function ensureValidQuantity(): void
    {
        if (is_null($this->quantity)) {
            return;
        }

        throw_if($this->quantity <= 0, UnsupportedQuantityException::class);
    }

    protected function ensureTaxExemptionConsistency(): void
    {
        if (is_null($this->taxExemptionReason)) {
            return;
        }

        throw_if(
            $this->tax !== ItemTax::EXEMPT,
            ExemptionCanOnlyBeUsedWithExemptTaxException::class
        );
    }

    protected function ensureExemptionLawConsistency(): void
    {
        if (is_null($this->taxExemptionLaw)) {
            return;
        }

        throw_if(
            is_null($this->taxExemptionReason),
            ExemptionLawCanOnlyBeUsedWithExemptionException::class
        );
    }
}
