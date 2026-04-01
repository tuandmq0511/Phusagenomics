<?php

namespace App\Observers;

use App\Models\Post;
use App\Helpers\CacheHelper;

/**
 * Post Observer - Tự động clear cache khi post thay đổi
 */
class PostObserver
{
    /**
     * Handle the Post "created" event.
     */
    public function created(Post $post): void
    {
        CacheHelper::clearHomepageCache();
    }

    /**
     * Handle the Post "updated" event.
     */
    public function updated(Post $post): void
    {
        // Clear cache khi có thay đổi quan trọng
        if ($post->isDirty(['publish', 'created_at', 'image'])) {
            CacheHelper::clearHomepageCache();
        }
    }

    /**
     * Handle the Post "deleted" event.
     */
    public function deleted(Post $post): void
    {
        CacheHelper::clearHomepageCache();
    }

    /**
     * Handle the Post "restored" event.
     */
    public function restored(Post $post): void
    {
        CacheHelper::clearHomepageCache();
    }
}










