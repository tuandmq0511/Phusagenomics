<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use Illuminate\Http\Request;
use App\Repositories\Interfaces\ProductCatalogueRepositoryInterface as ProductCatalogueRepository;
use App\Services\Interfaces\ProductCatalogueServiceInterface as ProductCatalogueService;
use App\Services\Interfaces\ProductServiceInterface as ProductService;
use App\Repositories\Interfaces\ProductRepositoryInterface as ProductRepository;
use App\Repositories\Interfaces\ReviewRepositoryInterface as ReviewRepository;
use App\Services\Interfaces\WidgetServiceInterface  as WidgetService;
use App\Models\System;
use App\Models\ProductDocument;
use Illuminate\Support\Facades\Log;
use Cart;

class ProductController extends FrontendController
{
    protected $language;
    protected $system;
    protected $productCatalogueRepository;
    protected $productCatalogueService;
    protected $productService;
    protected $productRepository;
    protected $reviewRepository;
    protected $widgetService;

    public function __construct(
        ProductCatalogueRepository $productCatalogueRepository,
        ProductCatalogueService $productCatalogueService,
        ProductService $productService,
        ProductRepository $productRepository,
        ReviewRepository $reviewRepository,
        WidgetService $widgetService,
    ){
        $this->productCatalogueRepository = $productCatalogueRepository;
        $this->productCatalogueService = $productCatalogueService;
        $this->productService = $productService;
        $this->productRepository = $productRepository;
        $this->reviewRepository = $reviewRepository;
        $this->widgetService = $widgetService;
        parent::__construct(); 
    }


    /**
     * Download product document với tên file gốc
     */
    public function downloadDocument($id, $documentId, Request $request){
        $product = $this->productRepository->getProductById($id, $this->language, config('apps.general.defaultPublish'));
        if(is_null($product)){
            abort(404);
        }
        
        $document = $product->documents()->where('id', $documentId)->first();
        if(!$document){
            abort(404, 'Tài liệu không tồn tại');
        }
        
        $filePath = storage_path('app/public/' . $document->file_path);
        if(!file_exists($filePath)){
            // File mất nhưng bản ghi còn (xóa ngoài app, deploy thiếu storage...) → xóa bản ghi mồ côi để đồng bộ
            Log::warning('Product document file missing, removing orphan record', [
                'product_id' => $id,
                'document_id' => $documentId,
                'file_path' => $document->file_path,
            ]);
            $document->delete();
            abort(404, 'File không tồn tại');
        }
        
        // Lấy tên file gốc từ database
        $fileName = $document->file_name ?? basename($document->file_path);
        
        return response()->download($filePath, $fileName, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    public function index($id, $request){
        $language = $this->language;
        $product = $this->productRepository->getProductById($id, $this->language, config('apps.general.defaultPublish'));
        if(is_null($product)){
            abort(404);
        }
        $product = $this->productService->combineProductAndPromotion([$id], $product, true);
        
        // Kiểm tra xem khách hàng đã đăng nhập chưa
        $isGuest = !auth()->guard('customer')->check();

        $productCatalogue = $this->productCatalogueRepository->getProductCatalogueById($product->product_catalogue_id, $this->language);
        $breadcrumb = $this->productCatalogueRepository->breadcrumb($productCatalogue, $this->language);
        /* ------------------- */
        $category = recursive(
            $this->productCatalogueRepository->all([
                'languages' => function($query) use ($language){
                    $query->where('language_id', $language);
                }
            ], categorySelectRaw('product'))
        );

        $wishlist = Cart::instance('wishlist')->content();

        $widgets = $this->widgetService->getWidget([
            // ['keyword' => 'category', 'countObject' => true],
            // ['keyword' => 'homepage-customer', 'children' => true],
            // ['keyword' => 'category-highlight'],
            // ['keyword' => 'product', 'children' => true, 'promotion' => TRUE, 'object' => TRUE],
            ['keyword' => 'products-hl','promotion' => true],
            ['keyword' => 'categories', 'object' => true],
            // ['keyword' => 'home-intro'],
            // ['keyword' => 'home-project', 'object' => true],
            // ['keyword' => 'home-video', 'object' => true],
            // ['keyword' => 'home-whyus', 'object' => true],
            // ['keyword' => 'posts', 'object' => true],
        ], $this->language);



       


        // Xử lý sản phẩm đã xem
        $productSeen = [
            'id' => $product->id,
            'name' => $product->name ?? ($product->languages->first()->pivot->name ?? ''),
            'price' => $product->price ?? 0,
            'qty' => 1,
            'options' => [
                'canonical' => $product->canonical ?? ($product->languages->first()->pivot->canonical ?? ''),
                'image' => $product->image ?? '',
            ]
        ];

        // Kiểm tra xem sản phẩm đã tồn tại trong cart seen chưa
        $existingItem = Cart::instance('seen')->search(function($cartItem, $rowId) use ($product) {
            return $cartItem->id == $product->id;
        });

        // Nếu chưa có thì thêm vào, nếu có rồi thì cập nhật thời gian xem
        if ($existingItem->count() == 0) {
            Cart::instance('seen')->add($productSeen);
        }

        // Giới hạn số lượng sản phẩm đã xem (tối đa 8 sản phẩm)
        $cartSeen = Cart::instance('seen')->content();
        if ($cartSeen->count() > 8) {
            $itemsToRemove = $cartSeen->take($cartSeen->count() - 8);
            foreach ($itemsToRemove as $item) {
                Cart::instance('seen')->remove($item->rowId);
            }
            $cartSeen = Cart::instance('seen')->content();
        }

        // Map lại tên/canonical theo ngôn ngữ hiện tại để tránh dính dữ liệu locale cũ trong session.
        $seenLocalized = [];
        $seenIds = $cartSeen->pluck('id')->filter()->map(fn($id) => (int) $id)->unique()->values()->all();
        if (!empty($seenIds)) {
            $localizedProducts = $this->productRepository->wishlist($seenIds, $this->language);
            foreach ($localizedProducts as $localizedProduct) {
                $seenLocalized[(int) $localizedProduct->id] = [
                    'name' => $localizedProduct->name ?? '',
                    'canonical' => $localizedProduct->canonical ?? '',
                ];
            }
        }



        $config = $this->config();
        $system = $this->system;
        $seo = seo($product);
        return view('frontend.product.product.index', compact(
            'config',
            'seo',
            'system',
            'breadcrumb',
            'productCatalogue',
            'product',
            'category',
            'widgets',
            'wishlist',
            'cartSeen',
            'seenLocalized',
            'isGuest',
        ));
    }

    private function config(){
        return [
            'language' => $this->language,
            'js' => [
                'frontend/core/library/cart.js',
                'frontend/core/library/product.js',
                'frontend/core/library/review.js'
            ],
            'css' => [
                'frontend/core/css/product.css',
            ]
        ];
    }

}
