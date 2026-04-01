<?php

namespace App\Observers;

use App\Models\Product;
use App\Helpers\CacheHelper;

/**
 * Product Observer - Tự động clear cache khi product thay đổi
 */
class ProductObserver
{
    /**
     * Handle the Product "created" event.
     */
    public function created(Product $product): void
    {
        CacheHelper::clearHomepageCache();
        CacheHelper::clearCategoryCache();
    }

    /**
     * Handle the Product "updated" event.
     */
    public function updated(Product $product): void
    {
        // Clear cache khi có thay đổi quan trọng
        if ($product->isDirty(['publish', 'price', 'image', 'order', 'product_catalogue_id'])) {
            CacheHelper::clearHomepageCache();
            CacheHelper::clearCategoryCache();
        }
    }

    /**
     * Handle the Product "deleted" event.
     */
    public function deleted(Product $product): void
    {
        CacheHelper::clearHomepageCache();
        CacheHelper::clearCategoryCache();
    }

    /**
     * Handle the Product "restored" event.
     */
    public function restored(Product $product): void
    {
        CacheHelper::clearHomepageCache();
        CacheHelper::clearCategoryCache();
    }
}

