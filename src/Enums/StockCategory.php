<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Enums;

use CsarCrr\InvoicingIntegration\Traits\EnumOptions;

enum StockCategory: string
{
    use EnumOptions;

    case Merchandise = 'M';
    case RawMaterial = 'P';
    case FinishedProduct = 'A';
    case ByProduct = 'S';
    case WorkInProgress = 'T';
}
