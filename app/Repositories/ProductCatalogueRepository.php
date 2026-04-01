<?php

namespace App\Repositories;

use App\Models\ProductCatalogue;
use App\Repositories\Interfaces\ProductCatalogueRepositoryInterface;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;

/**
 * Class UserService
 * @package App\Services
 */
class ProductCatalogueRepository extends BaseRepository implements ProductCatalogueRepositoryInterface
{
    protected $model;

    public function __construct(
        ProductCatalogue $model
    ){
        $this->model = $model;
    }

    
    public function getProductCatalogueById(int $id = 0, $language_id = 0){
        // Lấy publish status từ config (mặc định publish = 2)
        // config('apps.general.defaultPublish') trả về ['publish','=', 2]
        // Lấy giá trị publish = 2 (phần tử cuối cùng của mảng)
        $defaultPublish = config('apps.general.defaultPublish');
        $publishValue = (is_array($defaultPublish) && count($defaultPublish) >= 3) ? $defaultPublish[2] : 2;
        
        // Tìm với ngôn ngữ hiện tại và filter publish status (chỉ lấy nhóm đã xuất bản)
        $productCatalogue = $this->model->select([
                'product_catalogues.id',
                'product_catalogues.parent_id',
                'product_catalogues.lft',
                'product_catalogues.rgt',
                'product_catalogues.image',
                'product_catalogues.icon',
                'product_catalogues.album',
                'product_catalogues.publish',
                'product_catalogues.follow',
                'product_catalogues.product_type',
                'tb2.name',
                'tb2.description',
                'tb2.content',
                'tb2.meta_title',
                'tb2.meta_keyword',
                'tb2.meta_description',
                'tb2.canonical',
            ]
        )
        ->join('product_catalogue_language as tb2', 'tb2.product_catalogue_id', '=','product_catalogues.id')
        ->where('tb2.language_id', '=', $language_id)
        ->where('product_catalogues.publish', '=', $publishValue)
        ->find($id);
        
        // Nếu không tìm thấy, fallback về ngôn ngữ mặc định (vi = 1)
        if(is_null($productCatalogue) && $language_id != 1){
            $productCatalogue = $this->model->select([
                    'product_catalogues.id',
                    'product_catalogues.parent_id',
                    'product_catalogues.lft',
                    'product_catalogues.rgt',
                    'product_catalogues.image',
                    'product_catalogues.icon',
                    'product_catalogues.album',
                    'product_catalogues.publish',
                    'product_catalogues.follow',
                    'product_catalogues.product_type',
                    'tb2.name',
                    'tb2.description',
                    'tb2.content',
                    'tb2.meta_title',
                    'tb2.meta_keyword',
                    'tb2.meta_description',
                    'tb2.canonical',
                ]
            )
            ->join('product_catalogue_language as tb2', 'tb2.product_catalogue_id', '=','product_catalogues.id')
            ->where('tb2.language_id', '=', 1) // Ngôn ngữ mặc định (tiếng Việt)
            ->where('product_catalogues.publish', '=', $publishValue)
            ->find($id);
        }
        
        return $productCatalogue;
    }

    public function getChildren($productCatalogue){
        return $this->model->select([
                'product_catalogues.id',
                'product_catalogues.parent_id',
                'product_catalogues.lft',
                'product_catalogues.rgt',
                'product_catalogues.image',
                'product_catalogues.icon',
                'product_catalogues.album',
                'product_catalogues.publish',
                'product_catalogues.follow',
            ]
        )
        ->join('product_catalogue_language as tb2', 'tb2.product_catalogue_id', '=','product_catalogues.id')
        ->where('lft' , '>=', $productCatalogue->lft)
        ->where('rgt', '<=', $productCatalogue->rgt)
        ->get();
    }

    public function getProductCatalogueByPublish($publish) {
        return $this->model->where('publish', $publish)->get();
    }


     public function getLatestProductCatalogues($limit = 4)
    {
        return $this->model
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }


     public function getSlideProductCatalogues($orderBy ='desc',$limit = 4)
        {
            return $this->model
                ->orderBy('created_at', $orderBy)
                ->limit($limit)
                ->get();
        }

    /**
     * Lấy tất cả các nhóm sản phẩm đã xuất bản (publish = 2) với languages relation
     * Sử dụng để hiển thị danh sách nhóm sản phẩm ở frontend
     */
    public function getAllPublishedCatalogues($language_id = 1){
        $defaultPublish = config('apps.general.defaultPublish');
        $publishValue = (is_array($defaultPublish) && count($defaultPublish) >= 3) ? $defaultPublish[2] : 2;
        
        return $this->model->select([
                'product_catalogues.id',
                'product_catalogues.parent_id',
                'product_catalogues.lft',
                'product_catalogues.rgt',
                'product_catalogues.level',
                'product_catalogues.image',
                'product_catalogues.icon',
                'product_catalogues.album',
                'product_catalogues.publish',
                'product_catalogues.follow',
                'product_catalogues.order',
            ])
            ->with(['languages' => function($query) use ($language_id) {
                // Load cả ngôn ngữ hiện tại và ngôn ngữ mặc định (1) để có thể fallback
                $query->whereIn('language_id', [$language_id, 1])
                      ->orderByRaw('CASE WHEN language_id = ? THEN 0 ELSE 1 END', [$language_id]);
            }])
            ->where('product_catalogues.publish', '=', $publishValue)
            ->orderBy('product_catalogues.order', 'ASC')
            ->orderBy('product_catalogues.lft', 'ASC')
            ->get();
    }

    /**
     * Danh sách admin: hiển thị đủ nhóm khi ngôn ngữ hiện tại chưa có bản dịch (fallback VN).
     */
    public function paginateWithLanguageFallback($request, int $languageId, int $fallbackLanguageId = 1)
    {
        $perPage = $request->integer('perpage');
        $keyword = addslashes($request->input('keyword'));
        $publish = $request->integer('publish');
        $path = $request->is('admin/*') ? 'admin/product/catalogue/index' : 'product/catalogue/index';

        $sortBy = $request->input('sortBy', 'order');
        $sortOrder = strtolower($request->input('sortOrder', 'asc')) === 'desc' ? 'DESC' : 'ASC';

        $query = $this->model->select([
                'product_catalogues.id',
                'product_catalogues.publish',
                'product_catalogues.image',
                'product_catalogues.level',
                'product_catalogues.order',
                'product_catalogues.product_type',
                DB::raw('COALESCE(cur.name, fb.name) as name'),
                DB::raw('COALESCE(cur.canonical, fb.canonical) as canonical'),
            ])
            ->leftJoin('product_catalogue_language as cur', function ($join) use ($languageId) {
                $join->on('cur.product_catalogue_id', '=', 'product_catalogues.id')
                    ->where('cur.language_id', '=', $languageId);
            })
            ->leftJoin('product_catalogue_language as fb', function ($join) use ($fallbackLanguageId) {
                $join->on('fb.product_catalogue_id', '=', 'product_catalogues.id')
                    ->where('fb.language_id', '=', $fallbackLanguageId);
            })
            ->with(['languages'])
            ->where(function ($q) {
                $q->whereNotNull('cur.product_catalogue_id')
                    ->orWhereNotNull('fb.product_catalogue_id');
            });

        if (! empty($keyword)) {
            $query->whereRaw('COALESCE(cur.name, fb.name) LIKE ?', ['%' . $keyword . '%']);
        }

        if (! empty($publish)) {
            $query->where('product_catalogues.publish', '=', $publish);
        }

        if ($sortBy === 'order') {
            $query->orderBy('product_catalogues.order', $sortOrder)
                ->orderBy('product_catalogues.lft', 'ASC');
        } else {
            $query->orderBy('product_catalogues.order', 'ASC')
                ->orderBy('product_catalogues.lft', 'ASC');
        }

        return $query->paginate($perPage)
            ->withQueryString()
            ->withPath('/' . $path);
    }

}