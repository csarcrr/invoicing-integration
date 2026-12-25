<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Traits;

use Spatie\LaravelData\Data;

trait HasMakeValidation
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function make(array $data): self
    {
        $itemsAdditionalData = static::collectItemsAdditionalData($data);
        $built = static::from($data);

        return static::restoreItemsAdditionalData($built, $itemsAdditionalData);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array<int|string, array<string, mixed>>>
     */
    protected static function collectItemsAdditionalData(array $data): array
    {
        return collect($data)
            ->filter(fn (mixed $value) => is_iterable($value))
            ->map(fn (iterable $items) => static::collectAdditionalDataByIndex($items))
            ->filter()
            ->all();
    }

    /**
     * @param  iterable<int|string, mixed>  $items
     * @return array<int|string, array<string, mixed>>
     */
    protected static function collectAdditionalDataByIndex(iterable $items): array
    {
        return collect($items)
            ->filter(fn (mixed $item) => $item instanceof Data)
            ->map(fn (Data $item) => $item->getAdditionalData())
            ->filter()
            ->all();
    }

    /**
     * @param  array<string, array<int|string, array<string, mixed>>>  $itemsAdditionalData
     */
    protected static function restoreItemsAdditionalData(self $built, array $itemsAdditionalData): self
    {
        foreach ($itemsAdditionalData as $property => $additionalDataByIndex) {
            /** @var iterable<int|string, Data> $builtItems */
            $builtItems = $built->{$property};
            $items = collect($builtItems);

            foreach ($additionalDataByIndex as $index => $additionalData) {
                $items->get($index)->additional($additionalData);
            }
        }

        return $built;
    }
}
