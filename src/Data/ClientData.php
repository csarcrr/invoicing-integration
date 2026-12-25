<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Data;

use Carbon\Carbon;
use CsarCrr\InvoicingIntegration\Contracts\DataNeedsValidation;
use CsarCrr\InvoicingIntegration\Enums\DueDateTerm;
use CsarCrr\InvoicingIntegration\Traits\HasMakeValidation;
use CsarCrr\InvoicingIntegration\Traits\HidesAdditionalData;
use CsarCrr\InvoicingIntegration\Transformers\Name;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class ClientData extends Data implements DataNeedsValidation
{
    use HasMakeValidation;
    use HidesAdditionalData;

    public function __construct(
        #[WithTransformer(Name::class)]
        public Optional|null|string $name,
        public Optional|string $email,
        public Optional|string $country,
        public Optional|LanguageData $language,
        public Optional|string $city,
        public Optional|string $address,
        #[MapName(SnakeCaseMapper::class)]
        public Optional|string $postalCode,
        public Optional|string $phone,
        public Optional|string $notes,

        public Optional|DueDateTerm $defaultPayDue,
        public Optional|float $discount,
        public Optional|float $creditLimit,
        public Optional|int $deliveryMethodId,
        public Optional|int $paymentMethodId,
        public Optional|int $paymentDay,
        public Optional|int $salesmanId,

        public Optional|string|int $vat,
        public Optional|string $id,
        public Optional|string $reference,
        public Optional|string $status,

        #[MapName(SnakeCaseMapper::class)]
        public Optional|bool $emailNotification,
        #[MapName(SnakeCaseMapper::class)]
        public Optional|bool $irsRetention,

        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public Carbon|Optional $date,

        public Optional|string $website = new Optional,
        public Optional|int $priceGroupId = new Optional,
    ) {}
}
