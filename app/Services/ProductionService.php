<?php

namespace App\Services;

use App\Services\Interfaces\ProductionServiceInterface;
use App\Repositories\Interfaces\ProductionRepositoryInterface as ProductionRepository;
use Illuminate\Support\Facades\DB;

class ProductionService extends BaseService implements ProductionServiceInterface
{
    protected $productionRepository;

    public function __construct(ProductionRepository $productionRepository)
    {
        $this->productionRepository = $productionRepository;
    }

    public function paginate($request)
    {
        $condition['keyword'] = !empty($request->input('keyword')) ? trim($request->input('keyword')) : '';
        $condition['status'] = $request->input('status');
        $condition['branch'] = $request->input('branch');
        $condition['group'] = $request->input('group');
        $condition['created_at'] = $request->input('created_at');
        $condition['perPage'] = $request->integer('perpage', 20);
        $condition['sortBy'] = $request->input('sortBy', 'id');
        $condition['sortOrder'] = $request->input('sortOrder', 'desc');

        // Thêm các trường tìm kiếm theo cột
        $condition['column_search'] = [
            'order_id' => !empty($request->input('search_order_id')) ? trim($request->input('search_order_id')) : '',
            'customer_name' => !empty($request->input('search_customer_name')) ? trim($request->input('search_customer_name')) : '',
            'customer_phone' => !empty($request->input('search_customer_phone')) ? trim($request->input('search_customer_phone')) : '',
            'po_code' => !empty($request->input('search_po_code')) ? trim($request->input('search_po_code')) : '',
            'product_name' => !empty($request->input('search_product_name')) ? trim($request->input('search_product_name')) : '',
            'status' => !empty($request->input('search_status')) ? trim($request->input('search_status')) : '',
            'branch' => !empty($request->input('search_branch')) ? trim($request->input('search_branch')) : '',
        ];
        
        return $this->productionRepository->paginate($condition);
    }

    public function create(array $params)
    {
        return $this->productionRepository->create($params);
    }

    public function findById(int $id)
    {
        return $this->productionRepository->findById($id);
    }

    public function update(array $params)
    {
        $id = $params['id'];
        unset($params['id']);
        
        try {
            DB::beginTransaction();
            $result = $this->productionRepository->update($id, $params);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int $id)
    {
        try {
            DB::beginTransaction();
            $result = $this->productionRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

