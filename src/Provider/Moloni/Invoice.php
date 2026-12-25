<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni;

use CsarCrr\InvoicingIntegration\Data\InvoiceData;
use CsarCrr\InvoicingIntegration\Enums\InvoiceType;
use CsarCrr\InvoicingIntegration\Provider\Invoice as BaseInvoice;

use function collect;

abstract class Invoice extends BaseInvoice
{
    use MapsEmptyStrings;

    /** @var array<int, InvoiceType> */
    protected array $typesWithAmountDiscount = [
        InvoiceType::Invoice,
        InvoiceType::InvoiceReceipt,
        InvoiceType::InvoiceSimple,
        InvoiceType::Order,
    ];

    /**
     * @param  array<string, mixed>  $document
     */
    protected function toInvoiceData(array $document): InvoiceData
    {
        $total = (float) ($document['net_value'] ?? 0);

        return InvoiceData::from([
            'id' => (int) $document['document_id'],
            'sequence' => $this->sequence($document),
            'total' => $this->toCents($total),
            'totalNet' => $this->toCents($total - (float) ($document['taxes_value'] ?? 0)),
            'atcud' => $this->atcud($document),
            'type' => InvoiceType::tryFrom($document['document_type']['saft_code'] ?? '') ?? $this->data->type,
            'reference' => $this->nullWhenEmpty($document['your_reference'] ?? null),
            'documentSeriesId' => empty($document['document_set_id']) ? null : (int) $document['document_set_id'],
        ])->additional(collect($document)->except($this->supportedProperties)->toArray());
    }

    /**
     * @param  array<string, mixed>  $document
     */
    protected function sequence(array $document): string
    {
        $type = $document['document_type']['saft_code'] ?? '';
        $set = $document['document_set']['name'] ?? '';
        $number = $document['number'] ?? 0;

        return "{$type} {$set}/{$number}";
    }
}
