<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider;

use AllowDynamicProperties;
use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Data\MultibancoReferenceData;

/**
 * Base class for Vendus invoice operations, holding invoice data and supported API response properties.
 *
 * @extends Base<InvoiceData>
 */
#[AllowDynamicProperties]
class Invoice extends Base
{
    protected bool $draft = false;

    public function asDraft(): static
    {
        $this->draft = true;

        return $this;
    }

    protected function issueDate(): Carbon
    {
        return $this->data->date?->copy() ?? Carbon::now();
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function atcud(array $document): ?string
    {
        $atcud = (string) ($document['atcud'] ?? '');

        return $atcud === '' ? null : $atcud;
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    protected function toMultibancoReference(array $payment, string $amountKey): ?MultibancoReferenceData
    {
        if (empty($payment['reference'])) {
            return null;
        }

        return MultibancoReferenceData::make([
            'entity' => isset($payment['entity']) ? (string) $payment['entity'] : null,
            'reference' => (string) $payment['reference'],
            'amount' => isset($payment[$amountKey]) ? $this->toCents((float) $payment[$amountKey]) : null,
        ]);
    }
}
