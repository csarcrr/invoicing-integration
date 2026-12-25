<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Vendus\User;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\User\ShouldFindUser;
use CsarCrr\InvoicingIntegration\Data\UserData;
use CsarCrr\InvoicingIntegration\Provider\Vendus\User;
use CsarCrr\InvoicingIntegration\Provider\Vendus\WrapsSingleEntries;
use CsarCrr\InvoicingIntegration\Traits\DetectsNoData;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Find extends User implements ShouldFindUser
{
    use DetectsNoData;
    use HasPaginator;
    use WrapsSingleEntries;

    /** @var Collection<string, mixed> */
    protected Collection $payload;

    /** @var Collection<int, UserData> */
    protected Collection $list;

    public function __construct()
    {
        $this->payload = collect();
        $this->list = collect();

        $this->buildUrl();
    }

    public function execute(): static
    {
        $response = Http::provider()->get($this->getUrl(), $this->getPayload()->toArray());

        if ($this->hasNoData($response)) {
            $this->updatePaginationDetails($response);
            $this->list = collect();

            return $this;
        }

        Http::handleUnwantedFailures($response);

        /** @var list<array<string, mixed>>|array<string, mixed> $users */
        $users = $response->json();

        $this->updatePaginationDetails($response);
        $entries = $this->toEntries($users);
        $this->list = collect($entries)->map(fn (array $user) => $this->toUserData($user))->values();

        return $this;
    }

    /**
     * @return Collection<int, UserData>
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
        $this->payload->put('page', $this->getCurrentPage());

        return $this->payload;
    }

    protected function buildUrl(): void
    {
        $this->url = 'account/users';
    }

    protected function updatePaginationDetails(Response $response): void
    {
        $this->totalPages((int) $response->header('X-Paginator-Pages') ?: 1);
    }
}
