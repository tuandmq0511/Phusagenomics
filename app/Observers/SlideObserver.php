<?php

namespace App\Observers;

use App\Models\Slide;
use App\Helpers\CacheHelper;
use Illuminate\Support\Facades\Log;

/**
 * Slide Observer - Tự động clear cache khi slide thay đổi
 * Đảm bảo banner-login hiển thị ngay lập tức khi admin bật/tắt
 */
class SlideObserver
{
    /**
     * Handle the Slide "created" event.
     */
    public function created(Slide $slide): void
    {
        $this->clearSlideCache($slide);
    }

    /**
     * Handle the Slide "updated" event.
     */
    public function updated(Slide $slide): void
    {
        // Clear cache khi có thay đổi quan trọng
        if ($slide->isDirty(['publish', 'keyword', 'setting', 'item'])) {
            $this->clearSlideCache($slide);
            Log::info("Slide cache cleared after update: {$slide->keyword}, publish={$slide->publish}");
        }
    }

    /**
     * Handle the Slide "deleted" event.
     */
    public function deleted(Slide $slide): void
    {
        $this->clearSlideCache($slide);
    }

    /**
     * Handle the Slide "restored" event.
     */
    public function restored(Slide $slide): void
    {
        $this->clearSlideCache($slide);
    }

    /**
     * Clear homepage cache (chứa slides)
     */
    private function clearSlideCache(Slide $slide): void
    {
        CacheHelper::clearHomepageCache();
        Log::info("Homepage cache cleared for slide: {$slide->keyword}");
    }
}
