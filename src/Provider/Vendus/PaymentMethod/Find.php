<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\PaymentMethod;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PaymentMethod\ShouldFindPaymentMethod;
use CsarCrr\InvoicingIntegration\Data\PaymentMethodData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\PaymentMethod;
use CsarCrr\InvoicingIntegration\Provider\Vendus\WrapsSingleEntries;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find extends PaymentMethod implements ShouldFindPaymentMethod
{
    use DetectsNoData;
    use HasPaginator;
    use WrapsSingleEntries;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var Collection<int, PaymentMethodData> */
    protected Collection $list;

    public function __construct()
    {
        $this->payload = collect();
        $this->list = collect();
    }

    public function execute(): static
    {
        $request = Http::provider()->get('documents/paymentmethods');

        $this->totalPages(1);

        if ($this->hasNoData($request)) {
            $this->list = collect();

            return $this;
        }

        Http::handleUnwantedFailures($request);

        /** @var list<array<string, mixed>>|array<string, mixed> $results */
        $results = $request->json();

        $entries = $this->toEntries($results);
        $this->list = collect($entries)->map(fn (array $paymentMethod) => $this->toPaymentMethodData($paymentMethod))->values();

        return $this;
    }

    /**
     * @return Collection<int, PaymentMethodData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }
}
