<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Interfaces\ProductServiceInterface  as ProductService;
use App\Repositories\Interfaces\ProductRepositoryInterface  as ProductRepository;
use App\Repositories\Interfaces\ProductVariantRepositoryInterface  as ProductVariantRepository;
use App\Repositories\Interfaces\PromotionRepositoryInterface  as PromotionRepository;
use App\Models\Language;
use Gloudemans\Shoppingcart\Facades\Cart;


class ProductController extends Controller
{
    protected $productService;
    protected $productRepository;
    protected $productVariantRepository;
    protected $promotionRepository;
    protected $language;

    public function __construct(
        ProductRepository $productRepository,
        ProductVariantRepository $productVariantRepository,
        PromotionRepository $promotionRepository,
        ProductService $productService,
    ){
        $this->productRepository = $productRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->promotionRepository = $promotionRepository;
        $this->productService = $productService;
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            return $next($request);
        });
    }

    public function search(Request $request){
        $query = $request->input('q');
        $page = $request->input('page', 1);
        $perPage = 20;
        
        $products = \App\Models\Product::with([
            'languages' => function($q) {
                $q->where('language_id', $this->language);
            },
            'product_catalogues' => function($q) {
                $q->select('product_catalogues.id', 'product_catalogues.product_type');
            }
        ])
        ->where('publish', 2)
        ->when($query, function($q) use ($query) {
            $q->whereHas('languages', function($subQuery) use ($query) {
                $subQuery->where('product_language.name', 'LIKE', "%{$query}%");
            });
        })
        ->orderBy('id', 'desc')
        ->paginate($perPage);
        
        // ✅ Batch load parent catalogues to avoid N+1
        $catalogueIds = $products->getCollection()->map(function($product) {
            $catalogue = $product->product_catalogues->first();
            if ($catalogue && $catalogue->id) {
                return $catalogue->id;
            }
            return $product->product_catalogue_id;
        })->filter()->unique()->toArray();
        
        $catalogueModels = [];
        $parentCatalogues = [];
        if (!empty($catalogueIds)) {
            $catalogueModels = \App\Models\ProductCatalogue::whereIn('id', $catalogueIds)
                ->get(['id', 'level', 'parent_id'])
                ->keyBy('id');
            
            // Get parent IDs for level 3 catalogues
            $parentIds = $catalogueModels->where('level', '>', 2)
                ->pluck('parent_id')
                ->filter()
                ->unique()
                ->toArray();
            
            if (!empty($parentIds)) {
                $parentCatalogues = \App\Models\ProductCatalogue::whereIn('id', $parentIds)
                    ->where('level', 2)
                    ->get(['id', 'level'])
                    ->keyBy('id');
            }
        }
        
        // Transform data for select2
        $transformed = $products->getCollection()->map(function($product) use ($catalogueModels, $parentCatalogues) {
            $catalogue = $product->product_catalogues->first();
            $productType = $catalogue && $catalogue->product_type
                ? strtolower($catalogue->product_type)
                : null;

            if (!$productType && function_exists('getPOPrefixFromCatalogueId')) {
                $productType = strtolower(
                    getPOPrefixFromCatalogueId($product->product_catalogue_id ?? optional($catalogue)->id) ?? ''
                ) ?: null;
            }

            // ✅ Ưu tiên lấy product_catalogue_id từ relationship trước, sau đó mới từ cột
            $catalogueId = null;
            if ($catalogue && $catalogue->id) {
                $catalogueId = $catalogue->id;
            } elseif ($product->product_catalogue_id) {
                $catalogueId = $product->product_catalogue_id;
            }

            // ✅ OPTIMIZED: Nếu nhóm là level 3, tìm nhóm cha (level 2) từ batch-loaded data
            if ($catalogueId && isset($catalogueModels[$catalogueId])) {
                $catalogueModel = $catalogueModels[$catalogueId];
                if ($catalogueModel->level > 2 && $catalogueModel->parent_id && isset($parentCatalogues[$catalogueModel->parent_id])) {
                    $catalogueId = $catalogueModel->parent_id;
                }
            }

            $result = [
                'id' => $product->id,
                'name' => $product->languages->first()->pivot->name ?? $product->name,
                'price' => $product->price ?? 0,
                'code' => $product->code ?? '',
                'product_type' => $productType,
                'product_catalogue_id' => $catalogueId,
                'vat_rate' => (float)($product->vat_rate ?? 10), // ✅ Thêm VAT rate
            ];

            // Debug logging cho sản phẩm oligo
            if (stripos($result['name'], 'oligo') !== false) {
                \Log::info('Ajax Product Search - Oligo Product', [
                    'product_id' => $product->id,
                    'product_name' => $result['name'],
                    'product_catalogue_id_from_column' => $product->product_catalogue_id,
                    'catalogue_from_relationship' => $catalogue ? $catalogue->id : null,
                    'final_catalogue_id' => $catalogueId,
                    'product_type' => $productType
                ]);
            }

            return $result;
        });
        
        return response()->json([
            'data' => $transformed,
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
        ]);
    }
    
    public function loadProductPromotion(Request $request){
        $get = $request->input();
        $loadClass = loadClass($get['model']);
        
        
        if($get['model'] == 'Product'){
            $condition = [
                ['tb2.language_id', '=', $this->language]
            ];
            if(isset($get['keyword']) && $get['keyword'] != ''){
                $keywordCondition = ['tb2.name','LIKE', '%'.$get['keyword'].'%'];
                array_push($condition, $keywordCondition);
            }
            $objects = $loadClass->findProductForPromotion($condition);
        }else if($get['model'] == 'ProductCatalogue'){

            $conditionArray['keyword'] = ($get['keyword']) ?? null;
            $conditionArray['where'] = [
                ['tb2.language_id', '=', $this->language]
            ];

            $objects = $loadClass->pagination(
                [
                    'product_catalogues.id', 
                    'tb2.name', 
                ], 
                $conditionArray, 
                20,
                ['path' => 'product.catalogue.index'],  
                ['product_catalogues.id', 'DESC'],
                [
                    ['product_catalogue_language as tb2','tb2.product_catalogue_id', '=' , 'product_catalogues.id']
                ], 
                []
            );
        }
        
        return response()->json([
            'model' => ($get['model']) ?? 'Product' ,
            'objects' => $objects,
        ]);
    }
   
    public function filter(Request $request){
        $products = $this->productService->filter($request);

        $html = $this->renderFilterProduct($products);

        return response()->json([
            'data' => $html ,
        ]);
    }

    public function renderFilterProduct($products){

        $html = '';
        if(!is_null($products) && count($products)){
            $html .= '<div class="uk-grid uk-grid-medium">';
                foreach($products as  $product){
                    $name = $product->languages->first()->pivot->name;
                    $canonical = write_url($product->languages->first()->pivot->canonical);
                    $image = image($product->image);
                    $price = getPrice($product);
                    $catName = $product->product_catalogues->first()->languages->first()->pivot->name;
                    $review = getReview($product);
                    $html .= '<div class="uk-width-large-1-4 mb20">';
                        $html .= '<div class="product-item product">';
                        if($price['percent'] > 0){
                            $html .= "<div class='badge badge-bg-1'>-{$price['percent']}%</div>";
                        }
                        $html .= "<a href='$canonical' class='image img-scaledown img-zoomin'><img src='$image' alt='$name'></a>";
                            $html .= '<div class="info">';


                                // $html .= "<div class='category-title'><a href='$canonical' title='$name'>$catName</a></div>";
                                $html .= "<h3 class='title'><a href='$canonical' title='$name'>$name</a></h3>";
                                $html .= '<div class="rating">';
                                    $html .= '<div class="uk-flex uk-flex-middle">';
                                        $html .= '<div class="star-rating">';
                                            $html .= '<div class="stars" style="--star-width: '.$review['star'].'%"></div>';
                                        $html .= '</div>';
                                        $html .= '<span class="rate-number">('.$review['count'].' đánh giá)</span>';
                                    $html .= '</div>';
                                $html .= '</div>';
                                $html .= '<div class="product-group">';
                                    $html .= '<div class="uk-flex uk-flex-middle uk-flex-space-between">';
                                        $html .= $price['html'];
                                    $html .= '</div>';
                                $html .= '</div>';
                            $html .= '</div>';
                        $html .= '</div>';
                    $html .= '</div>';
                }
            $html .= '</div>';

            $html .= $products->links('pagination::bootstrap-4');

        }else{
            $html .= '<div class="no-result">Không có sản phẩm phù hợp</div>';
        }


        return $html;
    }

    public function wishlist(Request $request){
        $id = $request->input('id');
        $wishlist = Cart::instance('wishlist')->content();
        $itemIndex = $wishlist->search(function ($item, $rowId) use ($id) {
            return $item->id === $id;
        });
        
        $response['code'] = 0;
        $response['message'] = '';
        if ($itemIndex !== false) {
            Cart::instance('wishlist')->remove($wishlist->keyBy('id')[$id]->rowId);

            $response['code'] = 1;
            $response['message'] = 'Sản phẩm đã được xóa khỏi danh sách yêu thích';

        } else {
            Cart::instance('wishlist')->add([
                'id' => $id,
                'name' => 'wishlist item',
                'qty' => 1,
                'price' => 0,
            ]);

            $response['code'] = 2;
            $response['message'] = 'Đã thêm sản phẩm vào danh sách yêu thích';
        }

        return response()->json($response);
    }
    
    // ✅ Load variants của sản phẩm cho form tạo đơn tay
    public function getVariants($productId) {
        try {
            $product = \App\Models\Product::find($productId);
            
            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm không tồn tại',
                    'data' => []
                ], 404);
            }
            
            $variants = $product->product_variants()->orderBy('order', 'asc')->orderBy('id', 'asc')->get();
            
            $variantsData = $variants->map(function($variant) {
                return [
                    'id' => $variant->id,
                    'uuid' => $variant->uuid,
                    'code' => $variant->code,
                    'specification' => $variant->specification,
                    'delivery_time' => $variant->delivery_time,
                    'price' => (float)($variant->price ?? 0),
                ];
            });
            
            return response()->json([
                'success' => true,
                'data' => $variantsData,
                'variants' => $variantsData // Backward compatibility
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading product variants', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi tải thuộc tính sản phẩm',
                'data' => []
            ], 500);
        }
    }
    
}
