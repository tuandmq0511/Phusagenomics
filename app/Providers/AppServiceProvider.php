<?php

namespace App\Providers;

use App\Http\ViewComposers\AgencyComposer;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use DateTime;
use Carbon\Carbon;
use App\Http\ViewComposers\SystemComposer;
use App\Http\ViewComposers\MenuComposer;
use App\Http\ViewComposers\LanguageComposer;
use App\Http\ViewComposers\CategoryComposer;
use App\Http\ViewComposers\CartComposer;
use App\Http\ViewComposers\WishlistComposer;
use App\Http\ViewComposers\CustomerComposer;
use App\Http\ViewComposers\ProductCatalogueComposer;
use App\Models\Language;
use App\Models\Order;
use App\Models\Production;
use App\Models\AdminChatMessage;
use App\Models\Customer;
use App\Models\Post;
use App\Models\Product;
use App\Models\System;
use App\Models\Slide;
use App\Observers\OrderObserver;
use App\Observers\ProductionObserver;
use App\Observers\AdminChatMessageObserver;
use App\Observers\CustomerObserver;
use App\Observers\PostObserver;
use App\Observers\ProductObserver;
use App\Observers\SystemObserver;
use App\Observers\SlideObserver;
use Illuminate\Pagination\LengthAwarePaginator;
use Gloudemans\Shoppingcart\Facades\Cart;

class AppServiceProvider extends ServiceProvider
{

    public $bindings = [
        'App\Services\Interfaces\UserServiceInterface' => 'App\Services\UserService',
        'App\Services\Interfaces\UserCatalogueServiceInterface' => 'App\Services\UserCatalogueService',
        'App\Services\Interfaces\CustomerServiceInterface' => 'App\Services\CustomerService',
        'App\Services\Interfaces\CustomerCatalogueServiceInterface' => 'App\Services\CustomerCatalogueService',
        'App\Services\Interfaces\LanguageServiceInterface' => 'App\Services\LanguageService',
        'App\Services\Interfaces\PostCatalogueServiceInterface' => 'App\Services\PostCatalogueService',
        'App\Services\Interfaces\GenerateServiceInterface' => 'App\Services\GenerateService',
        'App\Services\Interfaces\PermissionServiceInterface' => 'App\Services\PermissionService',
        'App\Services\Interfaces\PostServiceInterface' => 'App\Services\PostService',
        'App\Services\Interfaces\ProductCatalogueServiceInterface' => 'App\Services\ProductCatalogueService',
        'App\Services\Interfaces\ProductServiceInterface' => 'App\Services\ProductService',
        'App\Services\Interfaces\ProductCatalogueServiceInterface' => 'App\Services\ProductCatalogueService',
        'App\Services\Interfaces\ProductServiceInterface' => 'App\Services\ProductService',
        'App\Services\Interfaces\SystemServiceInterface' => 'App\Services\SystemService',
        'App\Services\Interfaces\MenuCatalogueServiceInterface' => 'App\Services\MenuCatalogueService',
        'App\Services\Interfaces\MenuServiceInterface' => 'App\Services\MenuService',
        'App\Services\Interfaces\SlideServiceInterface' => 'App\Services\SlideService',
        'App\Services\Interfaces\WidgetServiceInterface' => 'App\Services\WidgetService',
        'App\Services\Interfaces\PromotionServiceInterface' => 'App\Services\PromotionService',
        'App\Services\Interfaces\SourceServiceInterface' => 'App\Services\SourceService',
        'App\Services\Interfaces\CartServiceInterface' => 'App\Services\CartService',
        'App\Services\Interfaces\OrderServiceInterface' => 'App\Services\OrderService',
        'App\Services\Interfaces\ReviewServiceInterface' => 'App\Services\ReviewService',
        'App\Services\Interfaces\DistributionServiceInterface' => 'App\Services\DistributionService',
        'App\Services\Interfaces\AgencyServiceInterface' => 'App\Services\AgencyService',
        'App\Services\Interfaces\ConstructServiceInterface' => 'App\Services\ConstructService',
        'App\Services\Interfaces\ProductionServiceInterface' => 'App\Services\ProductionService',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach($this->bindings as $key => $val)
        {
            $this->app->bind($key, $val);
        }

        $this->app->register(RepositoryServiceProvider::class);

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        
        // Kiểm tra xem bảng languages có tồn tại không trước khi truy vấn
        if (!Schema::hasTable('languages')) {
            return;
        }
        
        Validator::extend('custom_date_format', function($attribute, $value, $parameters, $validator){
            return Datetime::createFromFormat('d/m/Y H:i', $value) !== false;
        });

        Validator::extend('custom_after', function($attribute, $value, $parameters, $validator){
            $startDate = Carbon::createFromFormat('d/m/Y H:i', $validator->getData()[$parameters[0]]);
            $endDate = Carbon::createFromFormat('d/m/Y H:i', $value);
            
            return $endDate->greaterThan($startDate) !== false;
        });


        // Phải resolve language_id khi render view (sau middleware), không gắn lúc boot —
        // nếu không sidebar/menu/system cache sẽ luôn theo locale mặc định config, lệch với cờ ngôn ngữ admin.
        //
        // PERF: dùng static guard + View::share() để chỉ chạy 1 lần/request thay vì
        // chạy lại cho mỗi @include (mỗi trang có thể render 15-20 sub-views).
        view()->composer('*', function ($view) {
            static $initialized = false;
            if ($initialized) {
                return;
            }
            $initialized = true;

            $locale = strtolower((string) app()->getLocale());
            $localeAliases = [
                'vi' => ['vi', 'vn', 'vietnamese'],
                'vn' => ['vn', 'vi', 'vietnamese'],
                'en' => ['en', 'eng', 'english', 'en-us', 'en_us', 'us'],
            ];

            $languageCandidates = $localeAliases[$locale] ?? [$locale];
            $languageCandidates = array_values(array_unique(array_filter($languageCandidates)));

            $language = Language::query()
                ->whereIn('canonical', $languageCandidates)
                ->first();
            if (! $language) {
                $language = Language::query()
                    ->where('current', 1)
                    ->whereNull('deleted_at')
                    ->first();
            }
            if (! $language) {
                $language = Language::first();
            }
            if (! $language) {
                return;
            }

            $composerClasses = [
                SystemComposer::class,
                MenuComposer::class,
                LanguageComposer::class,
                CategoryComposer::class,
                CartComposer::class,
                WishlistComposer::class,
                CustomerComposer::class,
                AgencyComposer::class,
                ProductCatalogueComposer::class,
            ];

            // Snapshot keys already in the view (shared globals etc.) before composers run
            $keysBefore = array_keys($view->getData());

            foreach ($composerClasses as $val) {
                $composer = app()->make($val, ['language' => $language->id]);
                $composer->compose($view);
            }

            // Share all data the composers added so subsequent sub-views get it automatically
            // without re-running any composer.
            foreach ($view->getData() as $key => $value) {
                if (!in_array($key, $keysBefore, true)) {
                    \Illuminate\Support\Facades\View::share($key, $value);
                }
            }
        });
        
        // Đăng ký Observer cho Order
        Order::observe(OrderObserver::class);
        
        // Đăng ký Observer cho Production
        Production::observe(ProductionObserver::class);
        
        // Đăng ký Observer cho AdminChatMessage
        AdminChatMessage::observe(AdminChatMessageObserver::class);
        
        // Đăng ký Observer cho Customer (clear cache khi thay đổi)
        Customer::observe(CustomerObserver::class);
        
        // Đăng ký Observer cho Post (auto clear cache khi update)
        Post::observe(PostObserver::class);
        
        // Đăng ký Observer cho Product (auto clear cache khi update)
        Product::observe(ProductObserver::class);
        
        // Đăng ký Observer cho System (auto clear cache khi update config)
        System::observe(SystemObserver::class);
        
        // Đăng ký Observer cho Slide (auto clear homepage cache khi bật/tắt slide)
        Slide::observe(SlideObserver::class);
    }
}
