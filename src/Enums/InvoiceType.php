<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Enums;

use CsarCrr\InvoicingIntegration\Traits\EnumOptions;

enum InvoiceType: string
{
    use EnumOptions;

    case Invoice = 'FT';
    case InvoiceReceipt = 'FR';
    case InvoiceSimple = 'FS';
    case Receipt = 'RG';
    case Transport = 'GT';
    case CreditNote = 'NC';
    case Quote = 'OT';
    case Order = 'EC';
    case DeliveryNote = 'GR';
    case OwnAssetsMovementGuide = 'GA';
}
