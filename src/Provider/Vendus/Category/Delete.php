<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\Category;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category\ShouldDeleteCategory;
use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Delete extends Category implements ShouldDeleteCategory
{
    /** @var Collection<string, mixed> */
    protected Collection $payload;

    public function __construct(CategoryData $category)
    {
        $this->data = $category;
        $this->payload = collect();

        $this->buildUrl();
        $this->buildPayload();
    }

    public function execute(): void
    {
        $response = Http::provider()->patch($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return $this->payload;
    }

    protected function buildUrl(): void
    {
        throw_if(! is_int($this->data->id), InvalidArgumentException::class, 'Category ID is required.');

        $this->url = "products/categories/{$this->data->id}";
    }

    protected function buildPayload(): void
    {
        $this->payload->put('status', 'delete');
    }
}
