<?php

declare(strict_types=1);

namespace CsarCrr\InvoicingIntegration\Facades;

use CsarCrr\InvoicingIntegration\Actions\CategoryAction;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category\ShouldCreateCategory;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category\ShouldDeleteCategory;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category\ShouldFetchCategory;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category\ShouldFindCategory;
use CsarCrr\InvoicingIntegration\Contracts\IntegrationProvider\Category\ShouldUpdateCategory;
use CsarCrr\InvoicingIntegration\Data\CategoryData;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ShouldCreateCategory create(CategoryData $category)
 * @method static ShouldFetchCategory fetch(CategoryData $category)
 * @method static ShouldFindCategory find(?CategoryData $category = null)
 * @method static ShouldUpdateCategory update(CategoryData $category)
 * @method static ShouldDeleteCategory delete(CategoryData $category)
 *
 * @see \CsarCrr\InvoicingIntegration\Actions\CategoryAction
 */
class Category extends Facade
{
    public static function getFacadeAccessor(): string
    {
        return CategoryAction::class;
    }
}
