<?php

namespace App\Repositories;

use App\Models\Device;

class DeviceRepository extends BaseRepository
{
    protected $model;

    public function __construct(Device $model)
    {
        $this->model = $model;
    }

    public function getDeviceById(int $id = 0, int $language_id = 0)
    {
        return $this->model->select([
            'devices.id',
            'devices.price',
            'devices.status',
            \DB::raw('COALESCE(tb2.name, devices.name) as name'),
            \DB::raw('COALESCE(tb2.description, devices.description) as description'),
            'tb2.content',
            'tb2.meta_title',
            'tb2.meta_keyword',
            'tb2.meta_description',
            'tb2.canonical',
        ])
            ->leftJoin('device_language as tb2', function ($join) use ($language_id) {
                $join->on('tb2.device_id', '=', 'devices.id')
                    ->where('tb2.language_id', '=', $language_id);
            })
            ->with(['languages', 'labs'])
            ->where('devices.id', $id)
            ->first();
    }
}
