<?php

namespace App\Observers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Observer để tự động clear cache khi có thay đổi data
 * Giúp đảm bảo cache luôn fresh mà không cần clear thủ công
 */
class CacheObserver
{
    /**
     * Clear cache sau khi tạo mới record
     */
    public function created($model)
    {
        $this->clearRelatedCache($model);
    }

    /**
     * Clear cache sau khi update record
     */
    public function updated($model)
    {
        $this->clearRelatedCache($model);
    }

    /**
     * Clear cache sau khi xóa record
     */
    public function deleted($model)
    {
        $this->clearRelatedCache($model);
    }

    /**
     * Clear các cache liên quan dựa trên model type
     */
    private function clearRelatedCache($model)
    {
        $modelClass = get_class($model);
        
        try {
            // Clear cache dựa trên loại model
            switch($modelClass) {
                case 'App\Models\Post':
                case 'App\Models\PostCatalogue':
                    $this->clearPostCache();
                    break;
                    
                case 'App\Models\Product':
                case 'App\Models\ProductCatalogue':
                    $this->clearProductCache();
                    break;
                    
                case 'App\Models\Menu':
                case 'App\Models\MenuCatalogue':
                    $this->clearMenuCache();
                    break;
                    
                case 'App\Models\System':
                    $this->clearSystemCache();
                    break;
                    
                case 'App\Models\Promotion':
                    $this->clearPromotionCache();
                    break;
                    
                case 'App\Models\Widget':
                    $this->clearWidgetCache();
                    break;
                    
                case 'App\Models\Slide':
                    $this->clearSlideCache();
                    break;
            }
            
            Log::info("Cache cleared for model: {$modelClass}");
        } catch(\Exception $e) {
            Log::error("Error clearing cache for model {$modelClass}: " . $e->getMessage());
        }
    }

    /**
     * Clear post-related cache
     */
    private function clearPostCache()
    {
        // Clear homepage posts cache
        Cache::forget('homepage_data_lang_1');
        Cache::forget('homepage_data_lang_2');
        
        // Clear post catalogue cache patterns
        $this->clearCacheByPattern('post_*');
    }

    /**
     * Clear product-related cache
     */
    private function clearProductCache()
    {
        // Clear homepage cache (có products)
        Cache::forget('homepage_data_lang_1');
        Cache::forget('homepage_data_lang_2');
        
        // Clear category cache
        Cache::forget('category_with_products_lang_1');
        Cache::forget('category_with_products_lang_2');
        
        // Clear product catalogue composer cache
        $this->clearCacheByPattern('product_catalogues_composer_*');
    }

    /**
     * Clear menu cache
     */
    private function clearMenuCache()
    {
        Cache::forget('menu_lang_1');
        Cache::forget('menu_lang_2');
    }

    /**
     * Clear system config cache
     */
    private function clearSystemCache()
    {
        // Clear all system config cache
        $this->clearCacheByPattern('system_config_*');
        Cache::forget('system_config_lang_1');
        Cache::forget('system_config_lang_2');
        Cache::forget('system_logo');
        Cache::forget('default_language_id');
    }

    /**
     * Clear promotion cache
     */
    private function clearPromotionCache()
    {
        Cache::forget('homepage_data_lang_1');
        Cache::forget('homepage_data_lang_2');
    }

    /**
     * Clear widget cache
     */
    private function clearWidgetCache()
    {
        Cache::forget('homepage_data_lang_1');
        Cache::forget('homepage_data_lang_2');
    }

    /**
     * Clear slide cache
     */
    private function clearSlideCache()
    {
        Cache::forget('homepage_data_lang_1');
        Cache::forget('homepage_data_lang_2');
    }

    /**
     * Clear cache by pattern (for file/database cache drivers)
     * Note: Pattern clearing doesn't work with all cache drivers
     */
    private function clearCacheByPattern($pattern)
    {
        try {
            // Chỉ hoạt động với file cache driver
            if(config('cache.default') === 'file'){
                $cacheDir = storage_path('framework/cache/data');
                if(is_dir($cacheDir)){
                    $files = glob($cacheDir . '/*/' . str_replace('*', '*', $pattern));
                    foreach($files as $file){
                        if(is_file($file)){
                            @unlink($file);
                        }
                    }
                }
            }
        } catch(\Exception $e) {
            // Ignore errors - cache clearing không nên làm crash app
            Log::warning("Could not clear cache pattern {$pattern}: " . $e->getMessage());
        }
    }
}










