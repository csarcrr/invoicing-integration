<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Provider\Moloni\User;

use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\User\ShouldFindUser;
use CsarCrr\InvoicingIntegration\Data\UserData;
use CsarCrr\InvoicingIntegration\Provider\Moloni\MapsEmptyStrings;
use CsarCrr\InvoicingIntegration\Traits\HasPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function collect;

class Find implements ShouldFindUser
{
    use HasPaginator;
    use MapsEmptyStrings;

    /** @var Collection<int, UserData> */
    protected Collection $list;

    public function __construct()
    {
        $this->list = collect();
    }

    public function execute(): static
    {
        $response = Http::provider()->post($this->getUrl(), $this->getPayload()->toArray());

        Http::handleUnwantedFailures($response);

        /** @var array<int, array<string, mixed>> $results */
        $results = $response->json();

        $this->list = collect($results)->map(fn (array $user) => $this->toUserData($user))->values();

        return $this;
    }

    public function getUrl(): string
    {
        return 'users/getAll';
    }

    /**
     * @return Collection<string, mixed>
     */
    public function getPayload(): Collection
    {
        return collect([
            'qty' => $this->perPage,
            'offset' => ($this->getCurrentPage() - 1) * $this->perPage,
        ]);
    }

    /**
     * @return Collection<int, UserData>
     */
    public function get(): Collection
    {
        return $this->list;
    }

    /**
     * @param  array<string, mixed>  $user
     */
    protected function toUserData(array $user): UserData
    {
        return UserData::make([
            'id' => (int) $user['user_id'],
            'name' => $this->nullWhenEmpty($user['name'] ?? null),
            'email' => $this->nullWhenEmpty($user['email'] ?? null),
        ])->additional(collect($user)->except(['user_id', 'name', 'email'])->toArray());
    }
}
