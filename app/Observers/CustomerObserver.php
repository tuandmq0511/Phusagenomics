<?php

namespace App\Observers;

use App\Models\Customer;
use App\Helpers\CacheHelper;

/**
 * Customer Observer - Tự động clear cache khi customer thay đổi
 */
class CustomerObserver
{
    /**
     * Handle the Customer "created" event.
     */
    public function created(Customer $customer): void
    {
        CacheHelper::clearCustomersCache();
    }

    /**
     * Handle the Customer "updated" event.
     */
    public function updated(Customer $customer): void
    {
        // Chỉ clear cache nếu các fields quan trọng thay đổi
        if ($customer->isDirty(['name', 'email', 'code', 'publish'])) {
            CacheHelper::clearCustomersCache();
        }
    }

    /**
     * Handle the Customer "deleted" event.
     */
    public function deleted(Customer $customer): void
    {
        CacheHelper::clearCustomersCache();
    }

    /**
     * Handle the Customer "restored" event.
     */
    public function restored(Customer $customer): void
    {
        CacheHelper::clearCustomersCache();
    }

    /**
     * Handle the Customer "force deleted" event.
     */
    public function forceDeleted(Customer $customer): void
    {
        CacheHelper::clearCustomersCache();
    }
}





