<?php

namespace App\Repositories;

use App\Models\Location;

class LocationRepository extends BaseRepository
{
    protected $model;

    public function __construct(Location $model)
    {
        $this->model = $model;
    }

    public function getLocationById(int $id = 0, int $language_id = 0)
    {
        return $this->model->select([
            'locations.id',
            'locations.province_code',
            \DB::raw('COALESCE(tb2.name, locations.name) as name'),
            'tb2.description',
            'tb2.content',
            'tb2.meta_title',
            'tb2.meta_keyword',
            'tb2.meta_description',
            'tb2.canonical',
        ])
            ->leftJoin('location_language as tb2', function ($join) use ($language_id) {
                $join->on('tb2.location_id', '=', 'locations.id')
                    ->where('tb2.language_id', '=', $language_id);
            })
            ->with(['languages', 'labs', 'province'])
            ->where('locations.id', $id)
            ->first();
    }
}
