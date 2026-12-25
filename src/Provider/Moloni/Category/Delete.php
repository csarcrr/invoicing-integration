<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\Category;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category\ShouldDeleteCategory;
use CsarCrr\InvoicingIntegration\Data\CategoryData;
use CsarCrr\InvoicingIntegration\Exceptions\Providers\RequestFailedException;
use CsarCrr\InvoicingIntegration\Provider\Moloni\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

use function collect;
use function is_null;
use function throw_if;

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
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        throw_if(
            (int) $response->json('valid', 0) !== 1,
            RequestFailedException::class,
            (string) $response->json('message', 'Category could not be deleted.')
        );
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
        $this->url = 'productCategories/delete';
    }

    protected function buildPayload(): void
    {
        throw_if(is_null($this->data->id), InvalidArgumentException::class, 'Category ID is required.');

        $this->payload->put('category_id', $this->data->id);
    }
}
