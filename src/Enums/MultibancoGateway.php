<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Enums;

use CsarCrr\InvoicingIntegration\Traits\EnumOptions;

enum MultibancoGateway: string
{
    use EnumOptions;

    case Ifthenpay = 'ifthenpay';
    case Eupago = 'eupago';
}
