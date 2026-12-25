<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\PriceGroup;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\PriceGroup\ShouldCreatePriceGroup;
use CsarCrr\InvoicingIntegration\Data\PriceGroupData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Base;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;
use function is_null;
use function throw_if;

/** @extends Base<PriceGroupData> */
class Create extends Base implements ShouldCreatePriceGroup
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(PriceGroupData $priceGroup)
    {
        $this->data = $priceGroup;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if(
            (int) $response->json('valid', 0) !== 1,
            RequestFailedException::class,
            (string) $response->json('message', 'Price group could not be created.')
        );

        $this->data->id = (int) $response->json('price_class_id');

        return $this;
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    public function get(): PriceGroupData
    {
        return $this->data;
    }

    protected function buildUrl(): void
    {
        $this->url = 'PriceClasses/insert';
    }

    protected function buildPayload(): void
    {
        if (is_null($this->data->name)) {
            return;
        }

        $this->payload->put('title', $this->data->name);
    }
}
