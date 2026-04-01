<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use Illuminate\Http\Request;
use App\Repositories\Interfaces\SlideRepositoryInterface  as SlideRepository;
use App\Repositories\Interfaces\SystemRepositoryInterface  as SystemRepository;
use App\Repositories\Interfaces\PostCatalogueRepositoryInterface as PostCatalogueRepository;
use App\Services\Interfaces\WidgetServiceInterface  as WidgetService;
use App\Services\Interfaces\SlideServiceInterface  as SlideService;
use App\Services\Interfaces\PostServiceInterface as PostService;
use App\Enums\SlideEnum;
use App\Events\TestEvent;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Auth;


class HomeController extends FrontendController
{
    protected $language;
    protected $slideRepository;
    protected $systemRepository;
    protected $widgetService;
    protected $slideService;
    protected $system;
    protected $postCatalogueRepository;
    protected $postService;

    public function __construct(
        SlideRepository $slideRepository,
        WidgetService $widgetService,
        SlideService $slideService,
        SystemRepository $systemRepository,
        PostCatalogueRepository $postCatalogueRepository,
        PostService $postService,
    ){
        $this->slideRepository = $slideRepository;
        $this->widgetService = $widgetService;
        $this->slideService = $slideService;
        $this->systemRepository = $systemRepository;
        $this->postCatalogueRepository = $postCatalogueRepository;
        $this->postService = $postService;

        parent::__construct();
    }

    


    public function index(){

        // Cache toàn bộ homepage data để giảm queries nghiêm trọng (v2: fix locale id tiếng Việt ≠ 1)
        $cacheKey = "homepage_data_v2_lang_{$this->language}";
        $homeData = \Cache::remember($cacheKey, 1800, function(){ // Cache 30 phút
            
            $widgets = $this->widgetService->getWidget([
                ['keyword' => 'product', 'children' => true, 'promotion' => TRUE, 'object' => TRUE],
                ['keyword' => 'flash-sale','promotion' => true],
                ['keyword' => 'posts', 'object' => true],
                ['keyword' => 'workshop1', 'object' => true],
                ['keyword' => 'workshop2', 'object' => true],
                ['keyword' => 'product_banner', 'object' => true],
                ['keyword' => 'category-temp', 'object' => true],
                ['keyword' => 'tin-tuc-moi', 'object' => true],
                ['keyword' => 'hd-cong-dong', 'object' => true],
                ['keyword' => 'categories', 'object' => true],
                ['keyword' => 'slide-product-category', 'object' => true],
                ['keyword' => 'workshop-new', 'object' => true],
            ], $this->language);

            $slides = $this->slideService->getSlide([SlideEnum::BANNER, SlideEnum::MAIN, 'banner', 'danh-muc', 'banner-login'], $this->language);
            
            // Lấy nhóm bài viết "Nghiên Cứu Nổi Bật" (fallback tên tiếng Việt khi locale EN có tên khác trong DB)
            $nghienCuuCatalogue = $this->postCatalogueRepository->getPostCatalogueByNameOrFallback(
                'Nghiên Cứu Nổi Bật',
                $this->language,
                ['Featured Research', 'Nghiên cứu nổi bật']
            );
            $nghienCuuPosts = collect([]);
            
            if($nghienCuuCatalogue){
                $nghienCuuPosts = $this->postService->getLatestPostsByCatalogue($nghienCuuCatalogue, $this->language, 3);
            }
            
            // Lấy nhóm bài viết "Sản phẩm"
            $sanPhamCatalogue = $this->postCatalogueRepository->getPostCatalogueByNameOrFallback(
                'Sản phẩm',
                $this->language,
                ['Products', 'Product', 'Sản Phẩm']
            );
            $sanPhamPosts = collect([]);
            
            if($sanPhamCatalogue){
                $sanPhamPosts = $this->postService->getLatestPostsByCatalogue($sanPhamCatalogue, $this->language, 3);
            }
            
            return compact('widgets', 'slides', 'nghienCuuPosts', 'sanPhamPosts');
        });

        $config = $this->config();
        $system = $this->system;
        $seo = [
            'meta_title' => $this->system['seo_meta_title'],
            'meta_keyword' => $this->system['seo_meta_keyword'],
            'meta_description' => $this->system['seo_meta_description'],
            'meta_image' => $this->system['seo_meta_images'],
            'canonical' => config('app.url'),
        ];
        
        return view('frontend.homepage.home.index', compact(
            'config',
            'seo',
            'system',
        ) + $homeData);
    }

    public function ckfinder(){
        return view('frontend.homepage.home.ckfinder');
    }

  

    private function config(){
        return [
            'language' => $this->language,
            'css' => [
                'frontend/resources/plugins/OwlCarousel2-2.3.4/dist/assets/owl.carousel.min.css',
                'frontend/resources/plugins/OwlCarousel2-2.3.4/dist/assets/owl.theme.default.min.css'
            ],
            'js' => [
                'frontend/resources/plugins/OwlCarousel2-2.3.4/dist/owl.carousel.min.js',
                'https://getuikit.com/v2/src/js/components/sticky.js'
            ]
        ];
    }

}