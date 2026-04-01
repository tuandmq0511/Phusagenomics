<?php  
namespace App\Http\ViewComposers;

use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;
use App\Models\ProductCatalogue;
// use App\Services\Interfaces\WidgetServiceInterface  as WidgetService;
use App\Repositories\Interfaces\ProductCatalogueRepositoryInterface as ProductCatalogueRepository;


class ProductCatalogueComposer
{

    protected $widgetService;
    protected $productCatalogueRepository;

    public function __construct(
        // WidgetService $widgetService,
        ProductCatalogueRepository $productCatalogueRepository,
    ){
    //    $this->widgetService = $widgetService;
       $this->productCatalogueRepository = $productCatalogueRepository;
    }

    // public function compose(View $view)
    // {
        
    //     $categories = $this->productCatalogueRepository->all();
        
    //     // $categories = $this->productCatalogueRepository->getProductCatalogueByPublish(2);

        
    //     // $view->with('categories', $categories);

    //     // Lấy 4 danh mục mới nhất
    //     $category_temp = $this->productCatalogueRepository->getLatestProductCatalogues();

    //     $slide_category = $this->productCatalogueRepository->getSlideProductCatalogues('desc',10);


    //     $view->with([
    //         'categories' => $categories,
    //         'category_temp' => $category_temp,
    //         'slide_category' => $slide_category,
    //     ]);
    // }

    public function compose(View $view)
    {
        // ✅ PERFORMANCE: Cache ProductCatalogue data (ViewComposer chạy mỗi lần render view)
        // Cache key dựa trên orderBy và limit để tránh conflict
        $orderBy = strtolower(env('SLIDE_CATEGORY_ORDER_BY', 'desc'));
        $orderBy = in_array($orderBy, ['asc', 'desc']) ? $orderBy : 'desc';
        $limit = intval(env('SLIDE_CATEGORY_LIMIT', 10));
        $limit = $limit > 0 ? $limit : 10;
        
        // Cache categories - TTL 1 giờ
        $categories = Cache::remember('product_catalogues_composer_all', 3600, function() {
            return $this->productCatalogueRepository->all();
        });
        
        // Cache latest categories - TTL 1 giờ
        $category_temp = Cache::remember('product_catalogues_composer_latest', 3600, function() {
            return $this->productCatalogueRepository->getLatestProductCatalogues();
        });
        
        // Cache slide categories - TTL 1 giờ (key includes orderBy and limit)
        $cacheKey = 'product_catalogues_composer_slide_' . $orderBy . '_' . $limit;
        $slide_category = Cache::remember($cacheKey, 3600, function() use ($orderBy, $limit) {
            return $this->productCatalogueRepository->getSlideProductCatalogues($orderBy, $limit);
        });

        $view->with([
            'categories' => $categories,
            'category_temp' => $category_temp,
            'slide_category' => $slide_category,
        ]);
    }

   

}