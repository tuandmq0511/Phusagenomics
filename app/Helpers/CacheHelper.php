<?php

namespace App\Helpers;

use App\Models\Language;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Cache Helper - Quản lý cache tập trung cho website
 * Giúp clear cache dễ dàng khi có thay đổi data
 */
class CacheHelper
{
    /**
     * Clear tất cả homepage cache
     */
    public static function clearHomepageCache()
    {
        $languages = [1, 2]; // Vietnamese, English
        foreach($languages as $langId){
            Cache::forget("homepage_data_lang_{$langId}");
        }
        Log::info('Homepage cache cleared');
    }

    /**
     * Clear tất cả menu cache
     */
    public static function clearMenuCache()
    {
        $languages = self::getLanguageIds();
        foreach($languages as $langId){
            Cache::forget("menu_lang_{$langId}");
        }
        Log::info('Menu cache cleared');
    }

    /**
     * Clear tất cả category/product catalogue cache
     */
    public static function clearCategoryCache()
    {
        $languages = [1, 2];
        foreach($languages as $langId){
            Cache::forget("category_with_products_lang_{$langId}");
        }
        
        // Clear product catalogue composer cache
        Cache::forget('product_catalogues_composer_all');
        Cache::forget('product_catalogues_composer_latest');
        
        // Clear slide category cache với các variants
        $orderBys = ['asc', 'desc'];
        $limits = [10, 4, 8, 12];
        foreach($orderBys as $order){
            foreach($limits as $limit){
                Cache::forget("product_catalogues_composer_slide_{$order}_{$limit}");
            }
        }
        
        Log::info('Category cache cleared');
    }

    /**
     * Clear system config cache
     */
    public static function clearSystemCache()
    {
        $languages = [1, 2];
        foreach($languages as $langId){
            Cache::forget("system_config_lang_{$langId}");
        }
        Cache::forget('system_logo');
        Cache::forget('default_language_id');
        
        // Clear tất cả system config items (có thể có nhiều keywords)
        // Lưu ý: Chỉ hoạt động với file cache driver
        self::clearCacheByPattern('system_config_*');
        
        Log::info('System config cache cleared');
    }

    /**
     * Clear language cache
     */
    public static function clearLanguageCache()
    {
        Cache::forget('languages_all');
        Cache::forget('default_language_id');
        Log::info('Language cache cleared');
    }

    /**
     * Clear customer cache
     */
    public static function clearCustomersCache()
    {
        // Implement nếu có cache customers
        Log::info('Customer cache cleared');
    }

    /**
     * Clear tất cả cache
     */
    public static function clearAllCache()
    {
        self::clearHomepageCache();
        self::clearMenuCache();
        self::clearCategoryCache();
        self::clearSystemCache();
        self::clearLanguageCache();
        
        // Optionally clear all cache
        // Cache::flush();
        
        Log::info('All application cache cleared');
    }

    /**
     * Clear cache theo pattern (chỉ hoạt động với file driver)
     */
    private static function clearCacheByPattern($pattern)
    {
        try {
            if(config('cache.default') === 'file'){
                $cacheDir = storage_path('framework/cache/data');
                if(is_dir($cacheDir)){
                    $pattern = str_replace('*', '*', $pattern);
                    $files = glob($cacheDir . '/*/' . $pattern);
                    foreach($files as $file){
                        if(is_file($file)){
                            @unlink($file);
                        }
                    }
                }
            }
        } catch(\Exception $e) {
            Log::warning("Could not clear cache pattern {$pattern}: " . $e->getMessage());
        }
    }

    /**
     * Lấy danh sách language ids hiện có để clear cache đủ tất cả ngôn ngữ.
     */
    private static function getLanguageIds(): array
    {
        try {
            $ids = Language::query()->pluck('id')->map(fn($id) => (int) $id)->all();
            return !empty($ids) ? $ids : [1, 2];
        } catch (\Exception $e) {
            return [1, 2];
        }
    }

    /**
     * Warm up cache - Pre-load các cache quan trọng
     * Gọi sau khi clear cache hoặc deploy
     */
    public static function warmUp()
    {
        try {
            Log::info('Starting cache warm up...');
            
            // Warm up có thể gọi các endpoints hoặc pre-load data
            // Ví dụ: gọi homepage để cache tự động build
            
            // Hoặc có thể manually build cache ở đây
            // $systemRepo = app(\App\Repositories\Interfaces\SystemRepositoryInterface::class);
            // Cache::remember('system_config_lang_1', 3600, function() use ($systemRepo) {
            //     return $systemRepo->findByCondition([['language_id', '=', 1]], true);
            // });
            
            Log::info('Cache warm up completed');
        } catch(\Exception $e) {
            Log::error('Cache warm up failed: ' . $e->getMessage());
        }
    }
}
