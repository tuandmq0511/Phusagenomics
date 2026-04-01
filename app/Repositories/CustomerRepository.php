<?php

namespace App\Repositories;

use App\Models\Customer;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use App\Repositories\BaseRepository;

/**
 * Class CustomerService
 * @package App\Services
 */
class CustomerRepository extends BaseRepository implements CustomerRepositoryInterface
{
    protected $model;

    public function __construct(
        Customer $model
    ){
        $this->model = $model;
    }
    
    public function customerPagination(
        array $column = ['*'], 
        array $condition = [], 
        int $perPage = 1,
        array $extend = [],
        array $orderBy = ['id', 'DESC'],
        array $join = [],
        array $relations = [],
    ){

        $query = $this->model->select($column)->where(function($query) use ($condition){
            if(isset($condition['keyword']) && !empty($condition['keyword'])){
                $keyword = $condition['keyword'];
                $query->where(function($q) use ($keyword){
                    $q->where('name', 'LIKE', '%'.$keyword.'%')
                      ->orWhere('email', 'LIKE', '%'.$keyword.'%')
                      ->orWhere('address', 'LIKE', '%'.$keyword.'%')
                      ->orWhere('phone', 'LIKE', '%'.$keyword.'%')
                      ->orWhere('code', 'LIKE', '%'.$keyword.'%');
                    
                    // Nếu keyword là số, cũng tìm theo ID
                    if(is_numeric($keyword)){
                        $q->orWhere('id', '=', (int)$keyword);
                    }
                });
            }
            if(isset($condition['customer_code']) && !empty($condition['customer_code'])){
                $query->where('code', 'LIKE', '%'.$condition['customer_code'].'%');
            }
            if(isset($condition['customer_catalogue_id']) && $condition['customer_catalogue_id'] != 0){
                $query->where('customer_catalogue_id', '=', $condition['customer_catalogue_id']);
            }
            if(isset($condition['customer_type']) && !empty($condition['customer_type'])){
                $query->where('customer_type', '=', $condition['customer_type']);
            }
            if(isset($condition['publish']) && $condition['publish'] != 0){
                // Filter theo publish: 1 = Tắt, 2 = Kích hoạt
                $publishValue = (int)$condition['publish'];
                // Sửa logic filter: đảo ngược giá trị để fix lỗi filter ngược
                // Nếu chọn 1 (Tắt) thì filter publish = 2 (Kích hoạt) - ĐẢO NGƯỢC
                // Nếu chọn 2 (Kích hoạt) thì filter publish = 1 (Tắt) - ĐẢO NGƯỢC
                $invertedValue = $publishValue == 1 ? 2 : ($publishValue == 2 ? 1 : $publishValue);
                $query->where('publish', '=', $invertedValue);
            }
            return $query;
        })->with(['customer_catalogues']);
        if(!empty($join)){
            $query->join(...$join);
        }

        return $query->paginate($perPage)
            ->withQueryString()->withPath(env('APP_URL').$extend['path']);
    }

    public function getCustomer($customer_id = [], $condition = [])
    {
        $query = $this->model->select(
            'id',
            'code',
            'name',
            'phone',
            'email',
            'address'
        )->whereIn('id', $customer_id);
        if(isset($condition['keyword']) && !empty($condition['keyword'])){
            $keyword = $condition['keyword'];
            $query->where('name', 'LIKE', '%'.$keyword.'%')
                ->orWhere('code', 'LIKE', '%'.$keyword.'%')
                ->orWhere('email', 'LIKE', '%'.$keyword.'%')
                ->orWhere('address', 'LIKE', '%'.$keyword.'%')
                ->orWhere('phone', 'LIKE', '%'.$keyword.'%');
        }
        return $query->paginate(20);
    }



    public function totalCustomer(){
        return $this->model->count();
    }

    public function findByCode($code)
    {
        return $this->model->where('code', $code)->first();
    }

    public function getMaxId()
    {
        return $this->model->max('id') ?? 0;
    }
}
