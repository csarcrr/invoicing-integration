<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\PaymentMethod;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PaymentMethod\ShouldCreatePaymentMethod;
use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Enums\PaymentMethod as PaymentMethodEnum;
use CsarCrr\InvoicingIntegration\Provider\Vendus\PaymentMethod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Create extends PaymentMethod implements ShouldCreatePaymentMethod
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(PaymentMethodData $paymentMethod)
    {
        $this->data = $paymentMethod;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<string, mixed> $paymentMethod */
        $paymentMethod = $response->json();
        $additionalData = collect($paymentMethod)->except(['id', 'title'])->toArray();

        $this->data = $this->toPaymentMethodData($paymentMethod)->additional($additionalData);

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    public function get(): PaymentMethodData
    {
        return $this->data;
    }

    protected function buildUrl(): void
    {
        $this->url = 'documents/paymentmethods';
    }

    protected function buildPayload(): void
    {
        $additionalData = $this->data->getAdditionalData();

        $this->payload = collect([
            'title' => $this->data->name,
            'type' => $this->typeCode() ?? $additionalData['type'] ?? null,
            'change' => $additionalData['change'] ?? null,
            'status' => $additionalData['status'] ?? null,
        ])->reject(fn (mixed $value) => is_null($value));
    }

    protected function typeCode(): ?string
    {
        return match ($this->data->type) {
            PaymentMethodEnum::MONEY => 'NU',
            PaymentMethodEnum::MB => 'CD',
            PaymentMethodEnum::CREDIT_CARD => 'CC',
            PaymentMethodEnum::CURRENT_ACCOUNT => 'DNP',
            PaymentMethodEnum::MONEY_TRANSFER => 'TB',
            null => null,
        };
    }
}
