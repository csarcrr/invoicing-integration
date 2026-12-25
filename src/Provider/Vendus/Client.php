<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Provider\Client as BaseClient;

abstract class Client extends BaseClient
{
    use ParsesClientData;
}
