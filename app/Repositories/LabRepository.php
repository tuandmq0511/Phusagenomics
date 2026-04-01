<?php

namespace App\Repositories;

use App\Models\Lab;

class LabRepository extends BaseRepository
{
    protected $model;

    public function __construct(Lab $model)
    {
        $this->model = $model;
    }

    public function getLabById(int $id = 0, int $language_id = 0)
    {
        return $this->model->select([
            'labs.id',
            'labs.location_id',
            \DB::raw('COALESCE(tb2.address, labs.address) as address'),
            'labs.latitude',
            'labs.longitude',
            'labs.google_maps_url',
            'labs.staff_name',
            'labs.staff_phone',
            'labs.staff_email',
            \DB::raw('COALESCE(tb2.name, labs.name) as name'),
            \DB::raw('COALESCE(tb2.description, labs.description) as description'),
            'tb2.content',
            'tb2.meta_title',
            'tb2.meta_keyword',
            'tb2.meta_description',
            'tb2.canonical',
        ])
            ->leftJoin('lab_language as tb2', function ($join) use ($language_id) {
                $join->on('tb2.lab_id', '=', 'labs.id')
                    ->where('tb2.language_id', '=', $language_id);
            })
            ->with(['languages', 'location', 'devices'])
            ->where('labs.id', $id)
            ->first();
    }
}
