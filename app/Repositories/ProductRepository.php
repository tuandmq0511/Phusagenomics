<?php

namespace App\Repositories;

use App\Models\Product;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;

/**
 * Class UserService
 * @package App\Services
 */
class ProductRepository extends BaseRepository implements ProductRepositoryInterface
{
    protected $model;

    public function __construct(
        Product $model
    ){
        $this->model = $model;
    }

    public function search($keyword, $language_id){
        return $this->model->select([
                'products.id',
                'products.product_catalogue_id',
                'products.image',
                'products.icon',
                'products.album',
                'products.publish',
                'products.follow',
                'products.price',
                'products.vat_rate',
                'products.has_variants',
                'products.code',
                'products.made_in',
                'products.warranty',
                'tb2.name',
                'tb2.description',
                'tb2.content',
                'tb2.meta_title',
                'tb2.meta_keyword',
                'tb2.meta_description',
                'tb2.canonical',
            ]
        )
        ->join('product_language as tb2', 'tb2.product_id', '=','products.id')
        ->with([
            'product_catalogues',
            'product_variants',
            'reviews',
            'documents'
        ])
        ->where('tb2.language_id', '=', $language_id)
        ->where('products.publish', '=', 2)
        ->where('tb2.name', 'LIKE', '%'.$keyword.'%')
        ->orderBy('products.order', 'ASC')
        ->orderBy('products.id', 'DESC')
        ->get();
    }

    public function wishlist($ids, $language_id){
        return $this->model->select([
                'products.id',
                'products.product_catalogue_id',
                'products.image',
                'products.icon',
                'products.album',
                'products.publish',
                'products.follow',
                'products.price',
                'products.vat_rate',
                'products.has_variants',
                'products.code',
                'products.made_in',
                'tb2.name',
                'tb2.description',
                'tb2.content',
                'tb2.meta_title',
                'tb2.meta_keyword',
                'tb2.meta_description',
                'tb2.canonical',
            ]
        )
        ->join('product_language as tb2', 'tb2.product_id', '=','products.id')
        ->with([
            'product_catalogues',
            'product_variants',
            'reviews',
            'documents'
        ])
        ->where('tb2.language_id', '=', $language_id)
        ->where('products.publish', '=', 2)
        ->whereIn('products.id', $ids)
        ->orderBy('products.order', 'ASC')
        ->orderBy('products.id', 'DESC')
        ->get();
    }

    public function getProductById(int $id = 0, $language_id = 0, $condition = []){
        return $this->model->select([
                'products.id',
                'products.product_catalogue_id',
                'products.image',
                'products.icon',
                'products.album',
                'products.publish',
                'products.follow',
                'products.price',
                'products.vat_rate',
                'products.has_variants',
                'products.require_express_delivery',
                'products.processing_deadline_days',
                'products.min_order_quantity',
                'products.code',
                'products.made_in',
                'products.qrcode',
                'products.warranty',
                'products.iframe',
                'tb2.name',
                'tb2.description',
                'tb2.content',
                'tb2.meta_title',
                'tb2.meta_keyword',
                'tb2.meta_description',
                'tb2.canonical',
            ]
        )
        ->join('product_language as tb2', 'tb2.product_id', '=','products.id')
        ->with([
            'product_catalogues',
            'product_variants' => function($query) use ($language_id) {
                $query->with(['languages' => function($q) use ($language_id) {
                    $q->where('languages.id', $language_id);
                }]);
            },
            'reviews',
            'documents'
        ])
        ->where('tb2.language_id', '=', $language_id)
        // ->where([$condition])
        ->find($id);
    }

    public function findProductForPromotion($condition = [], $relation = []){
        $query = $this->model->newQuery();
        $query->select([
            'products.id',
            'products.image',
            'products.warranty',
            'tb2.name',
            'tb3.uuid',
            'tb3.id as product_variant_id',
            DB::raw('CONCAT(tb2.name, " - ", COALESCE(tb4.name, " Default")) as variant_name'),
            DB::raw('COALESCE(tb3.sku, products.code) as sku'),
            DB::raw('COALESCE(tb3.price, products.price) as price'),
        ]) ;
        $query->join('product_language as tb2','products.id', '=', 'tb2.product_id');
        $query->leftJoin('product_variants as tb3','products.id', '=', 'tb3.product_id');
        $query->leftJoin('product_variant_language as tb4', 'tb3.id', '=', 'tb4.product_variant_id');

        foreach($condition as $key => $val){
            $query->where($val[0], $val[1], $val[2]);
        }
        if(count($relation)){
            $query->with($relation);
        }
        $query->orderBy('id', 'desc');
        $query->groupBy('products.id');
        return $query->paginate(20);
    }

    public function filter($param, $perpage, $orderBy){
        $query = $this->model->newQuery();

        $query->select(
            'products.id',
            'products.price',
            'products.vat_rate',
            'products.image',
        );

        if(isset($param['select']) && count($param['select'])){
            foreach($param['select'] as $key => $val){
                if(is_null($val)) continue;
                $query->selectRaw($val);
            }
        }

        if(isset($param['join']) && count($param['join'])){
            foreach($param['join'] as $key => $val){
                if(is_null($val)) continue;
                $query->leftJoin($val[0], $val[1], $val[2], $val[3]);
            }
        }

        $query->where('products.publish', '=', 2);

        if(isset($param['where']) && count($param['where'])){
            foreach($param['where'] as $key => $val){
                $query->where($val);
            }
        }

        if(isset($param['whereRaw']) && count($param['whereRaw'])){
            $query->whereRaw($param['whereRaw'][0][0], $param['whereRaw'][0][1]);
        }

        if(isset($param['having']) && count($param['having'])){
            foreach($param['having'] as $key => $val){
                if(is_null($val)) continue;
                $query->having($val);
            }
        }

        $query->groupBy($orderBy);
        $query->with(['reviews', 'languages', 'product_catalogues']);
        
        // Sắp xếp theo order ASC, sau đó id DESC
        $query->orderBy('products.order', 'ASC');
        $query->orderBy('products.id', 'DESC');

        return $query->paginate($perpage);
    }

    public function paginateWithLanguageFallback($request, int $languageId, int $fallbackLanguageId = 1)
    {
        $perPage = $request->integer('perpage', 20);
        $keyword = addslashes($request->input('keyword'));
        $publish = $request->has('publish') ? $request->integer('publish') : null;
        $productCatalogueId = $request->integer('product_catalogue_id');

        $sortBy = $request->input('sortBy', 'order');
        $sortOrder = strtolower($request->input('sortOrder', 'asc')) === 'desc' ? 'DESC' : 'ASC';

        $query = $this->model->select([
                'products.id',
                'products.publish',
                'products.image',
                'products.order',
                'products.price',
                'products.vat_rate',
                'products.require_express_delivery',
                'products.processing_deadline_days',
                \DB::raw('COALESCE(cur.name, fb.name) as name'),
                \DB::raw('COALESCE(cur.canonical, fb.canonical) as canonical'),
            ])
            ->leftJoin('product_language as cur', function($join) use ($languageId){
                $join->on('cur.product_id', '=', 'products.id')
                    ->where('cur.language_id', '=', $languageId);
            })
            ->leftJoin('product_language as fb', function($join) use ($fallbackLanguageId){
                $join->on('fb.product_id', '=', 'products.id')
                    ->where('fb.language_id', '=', $fallbackLanguageId);
            })
            ->leftJoin('product_catalogue_product as tb3', 'products.id', '=', 'tb3.product_id')
            ->with(['product_catalogues'])
            ->where(function($q){
                $q->whereNotNull('cur.product_id')->orWhereNotNull('fb.product_id');
            });

        if($productCatalogueId > 0){
            $query->whereRaw(
                'tb3.product_catalogue_id IN (
                    SELECT DISTINCT product_catalogues.id
                    FROM product_catalogues
                    WHERE lft >= (SELECT lft FROM product_catalogues as pc WHERE pc.id = ?)
                    AND rgt <= (SELECT rgt FROM product_catalogues as pc WHERE pc.id = ?)
                )',
                [$productCatalogueId, $productCatalogueId]
            );
        }

        if(!empty($keyword)){
            $query->whereRaw('COALESCE(cur.name, fb.name) LIKE ?', ['%' . $keyword . '%']);
        }

        if(!empty($publish)){
            $query->where('products.publish', '=', $publish);
        }

        if ($sortBy === 'order') {
            $query->orderBy('products.order', $sortOrder)->orderBy('products.id', 'DESC');
        } else {
            $query->orderBy('products.order', 'ASC')->orderBy('products.id', 'DESC');
        }

        return $query->distinct('products.id')
            ->paginate($perPage)
            ->withQueryString()
            ->withPath('/admin/product/index');
    }


}
