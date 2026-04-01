<?php

namespace App\Repositories;

use App\Repositories\Interfaces\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use App\Models\Base;
use Illuminate\Support\Facades\DB;

/**
 * Class BaseService
 * @package App\Services
 */
class BaseRepository implements BaseRepositoryInterface
{
    protected $model;

    public function __construct(
        Model $model
    ){
        $this->model = $model;
    }

    public function pagination(
        array $column = ['*'], 
        array $condition = [], 
        int $perPage = 1,
        array $extend = [],
        array $orderBy = ['id', 'DESC'],
        array $join = [],
        array $relations = [],
        array $rawQuery = [],
        // int $currentPage = 1,
        
    ){
        $query = $this->model->select($column);
        return $query  
                ->keyword($condition['keyword'] ?? null)
                ->publish($condition['publish'] ?? null)
                ->method($condition['method'] ?? null)
                ->relationCount($relations ?? null)
                ->CustomWhere($condition['where'] ?? null)
                ->customWhereRaw($rawQuery['whereRaw'] ?? null)
                ->customJoin($join ?? null)
                ->customGroupBy($extend['groupBy'] ?? null)
                ->customOrderBy($orderBy ?? null)
                // ->toSql();
                ->paginate($perPage)
                ->withQueryString()->withPath('/'.$extend['path']);
    }

    public function create(array $payload = []){
        $model = $this->model->create($payload);
        return $model->fresh();
    }

    public function createBatch(array $payload = []){
        return $this->model->insert($payload);
    }

    public function update(int $id = 0, array $payload = []){
       $model = $this->findById($id);
       $model->fill($payload);
       $model->save();
       return $model;
    }

    public function updateOrInsert(array $payload = [], array $condition = []){
        return $this->model->updateOrInsert($condition, $payload);
    }

    public function updateByWhereIn(string $whereInField = '', array $whereIn = [], array $payload = []){
        return $this->model->whereIn($whereInField, $whereIn)->update($payload);
    }
 
    public function updateByWhere($condition = [], array $payload = []){
        $query = $this->model->newQuery();
        foreach($condition as $key => $val){
            $query->where($val[0], $val[1] , $val[2]);
        }
        return $query->update($payload);
    }
   

    public function delete(int $id = 0){
        return $this->findById($id)->delete();
    }

    public function forceDelete(int $id = 0){
        return $this->findById($id)->forceDelete();
    }

    public function forceDeleteByCondition(array $condition = []){
        $query = $this->model->newQuery();
        foreach($condition as $key => $val){
            $query->where($val[0], $val[1] , $val[2]);
        }
        return $query->forceDelete();
    }

    public function all(array $relation = [], string $selectRaw = ''){
        $query = $this->model->newQuery();
        $query->select('*');
        if(!empty($selectRaw)){
            $query->selectRaw($selectRaw);
        }
        $query->with($relation);
        return $query->get();
    }

    public function findById(
        int $modelId,
        array $column = ['*'],
        array $relation = [],
    ){
        return $this->model->select($column)->with($relation)->findOrFail($modelId);
    }

    public function findByCondition(
        $condition = [] , 
        $flag = false, 
        $relation = [], 
        array $orderBy = ['id', 'desc'],
        array $param = [],
        array $withCount = [],
    )
    {

        $query = $this->model->newQuery();
        foreach($condition as $key => $val){
            $query->where($val[0], $val[1] , $val[2]);
        }
        if(isset($param['whereIn'])){
            $query->whereIn($param['whereInField'], $param['whereIn']);
        }
        
        $query->with($relation);
        $query->withCount($withCount);
        $query->orderBy($orderBy[0], $orderBy[1]);
        return ($flag == false) ? $query->first() : $query->get();
    }

    public function findByWhereHas(array $condition = [], string $relation = '', string $alias = ''){
        return $this->model->with('languages')->whereHas($relation, function ($query) use ($condition, $alias) {
            foreach ($condition as $key => $val) {
                $query->where($alias . '.' . $key, $val);
            }
        })->first();
    }

    /**
     * Gắn bản ghi pivot belongsToMany. Với languages, id bên liên quan phải là language_id
     * (không phải id của post/product), nếu không cột "Đã dịch" sẽ luôn là Chưa dịch.
     */
    public function createPivot($model, array $payload = [], string $relation = ''){
        $relationship = $model->{$relation}();

        if ($relation === 'languages' && isset($payload['language_id'])) {
            $relatedId = $payload['language_id'];
            unset($payload['language_id']);
            $parentFk = $model->getForeignKey();
            unset($payload[$parentFk]);

            return $relationship->attach($relatedId, $payload);
        }

        if ($relation === 'product_catalogues' && isset($payload['product_catalogue_id'])) {
            $relatedId = $payload['product_catalogue_id'];
            unset($payload['product_catalogue_id']);
            $parentFk = $model->getForeignKey();
            unset($payload[$parentFk]);

            return $relationship->attach($relatedId, $payload);
        }

        return $relationship->attach($model->id, $payload);
    }


    public function findWidgetItem(array $condition = [],int $language_id = 1, string $alias = ''){
        return $this->model->with([
            'languages' => function($query) use ($language_id){
                $query->where('language_id', $language_id);
            }
        ])
        ->whereHas('languages', function ($query) use ($condition, $alias) {
            foreach ($condition as $key => $val) {
                $query->where($alias . '.' . $val[0], $val[1], $val[2]);
            }
        })->get(); 
    }

    public function recursiveCategory(string $parameter = '', $table = ''){
        $table = $table.'_catalogues';
        
        // Set recursion depth limit to prevent query abortion
        // Default MySQL limit is 1000, we'll set it to 10000 to handle deep hierarchies
        // Note: cte_max_recursion_depth is only available in MySQL 8.0.19+
        // Wrap in try-catch for compatibility with older MySQL versions
        try {
            DB::statement("SET SESSION cte_max_recursion_depth = 10000");
        } catch (\Exception $e) {
            // Variable not supported in this MySQL version, continue with default limit
            // The query will still work but will use the default recursion limit (1000)
        }
        
        $query = "
            WITH RECURSIVE category_tree AS (
                SELECT id, parent_id, deleted_at, 0 as depth
                FROM $table
                WHERE id IN (?)
                UNION ALL 
                SELECT c.id, c.parent_id, c.deleted_at, ct.depth + 1
                FROM $table as c
                JOIN category_tree as ct ON ct.id = c.parent_id
                WHERE ct.depth < 1000 AND c.deleted_at IS NULL
            )
            SELECT DISTINCT id FROM category_tree WHERE deleted_at IS NULL
        ";
         // Use parameter binding to prevent SQL injection
        $results = DB::select($query, [$parameter]);
        return $results;
    }

    public function findObjectByCategoryIds($catIds, $model, $language){
        $query = $this->model->newQuery();
        $query->select(
                $model.'s.*',
            )
            ->where(
                [config('apps.general.defaultPublish')]
            )
            ->with('languages', function($query) use ($language){
                $query->where('language_id', $language);
            })
            ->with($model.'_catalogues', function($query) use ($language){
                $query->with('languages', function($query) use ($language){
                    $query->where('language_id', $language);
                });
            });

            if($model === 'product'){
                $query->with('product_variants');
            }

            $query->join($model.'_catalogue_'.$model.' as tb2', 'tb2.'.$model.'_id', '=', $model.'s.id')
            ->whereIn('tb2.'.$model.'_catalogue_id', $catIds)
            ->orderBy($model.'s.'.$model.'_catalogue_id', 'desc')
            ->limit(10);

            return $query->get();
    }

    public function breadcrumb($model, $language){
        if(is_null($model)){
            return collect([]);
        }
        // Load languages với ưu tiên: ngôn ngữ hiện tại hoặc fallback về ngôn ngữ mặc định (1)
        return $this->findByCondition([
            ['lft', '<=', $model->lft],
            ['rgt', '>=', $model->rgt],
            config('apps.general.defaultPublish')
        ], true, [
            'languages' => function($query) use ($language){
                // Load cả ngôn ngữ hiện tại và ngôn ngữ mặc định để có thể fallback
                $query->whereIn('language_id', [$language, 1])
                      ->orderByRaw('CASE WHEN language_id = ? THEN 0 ELSE 1 END', [$language]);
            }
        ], ['lft', 'asc']);
    }

    public function searchInformation(array $conditions = [])
    { 
        $query = $this->model->newQuery();
        foreach ($conditions as $condition) {
            $query->{$condition[3] ?? 'where'}($condition[0], $condition[1], $condition[2]);
        }
        return $query->get();
    }

}

