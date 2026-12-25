<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus;

use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod as PaymentMethodEnum;
use CsarCrr\InvoicingIntegration\Provider\PaymentMethod as BasePaymentMethod;

abstract class PaymentMethod extends BasePaymentMethod
{
    /**
     * @param  array<string, mixed>  $paymentMethod
     */
    protected function toPaymentMethodData(array $paymentMethod): PaymentMethodData
    {
        return PaymentMethodData::make([
            'id' => $paymentMethod['id'],
            'name' => $paymentMethod['title'],
            'type' => $this->type((string) ($paymentMethod['type'] ?? '')),
        ]);
    }

    protected function type(string $type): ?PaymentMethodEnum
    {
        return match ($type) {
            'NU' => PaymentMethodEnum::MONEY,
            'CD' => PaymentMethodEnum::MB,
            'CC' => PaymentMethodEnum::CREDIT_CARD,
            'DNP' => PaymentMethodEnum::CURRENT_ACCOUNT,
            'TB' => PaymentMethodEnum::MONEY_TRANSFER,
            default => null,
        };
    }
}
