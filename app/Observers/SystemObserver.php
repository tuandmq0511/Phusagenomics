<?php

namespace App\Observers;

use App\Models\System;
use App\Helpers\CacheHelper;

/**
 * System Observer - Tự động clear cache khi system config thay đổi
 */
class SystemObserver
{
    /**
     * Handle the System "created" event.
     */
    public function created(System $system): void
    {
        CacheHelper::clearSystemCache();
    }

    /**
     * Handle the System "updated" event.
     */
    public function updated(System $system): void
    {
        CacheHelper::clearSystemCache();
        
        // Nếu update logo, clear homepage cache luôn
        if($system->keyword === 'logo'){
            CacheHelper::clearHomepageCache();
        }
    }

    /**
     * Handle the System "deleted" event.
     */
    public function deleted(System $system): void
    {
        CacheHelper::clearSystemCache();
    }
}










