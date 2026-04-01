<?php

namespace App\Repositories;

use App\Repositories\Interfaces\DistrictRepositoryInterface;
use App\Repositories\BaseRepository;
use App\Models\District;

/**
 * Class DistrictRepository
 * @deprecated Không còn sử dụng theo đơn vị hành chính mới. Hệ thống chỉ dùng Province -> Ward
 * Sử dụng WardRepository thay thế
 * @package App\Repositories
 */
class DistrictRepository extends BaseRepository implements DistrictRepositoryInterface
{
    protected $model;

    public function __construct(
        District $model
    ){
        $this->model = $model;
    }

    /**
     * @deprecated Sử dụng WardRepository::findWardByProvinceId() thay thế
     */
    public function findDistrictByProvinceId(int $province_id = 0){
        return $this->model->where('province_code','=', $province_id)->get();
    }
   
}
