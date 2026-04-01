<?php

namespace App\Repositories;

use App\Repositories\Interfaces\WardRepositoryInterface;
use App\Repositories\BaseRepository;
use App\Models\Ward;

/**
 * Class WardRepository
 * @package App\Repositories
 */
class WardRepository extends BaseRepository implements WardRepositoryInterface
{
    protected $model;

    public function __construct(
        Ward $model
    ){
        $this->model = $model;
    }

    public function findWardByProvinceId(int $province_id = 0){
        return $this->model->where('province_code','=', $province_id)->get();
    }
   
}

