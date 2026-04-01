<?php

namespace App\Repositories;

use App\Models\System;
use App\Repositories\Interfaces\SystemRepositoryInterface;
use App\Repositories\BaseRepository;

/**
 * Class UserService
 * @package App\Services
 */
class SystemRepository extends BaseRepository implements SystemRepositoryInterface
{
    protected $model;

    public function __construct(
        System $model
    ){
        $this->model = $model;
    }
public function getSystem()
{
    return [
        'site_name' => 'Lab Booking System',
        'email_support' => 'support@example.com'
    ];
}


}
