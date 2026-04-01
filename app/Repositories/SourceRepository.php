<?php

namespace App\Repositories;

use App\Models\Source;
use App\Repositories\Interfaces\SourceRepositoryInterface;
use App\Repositories\BaseRepository;

/**
 * Class UserService
 * @package App\Services
 */
class SourceRepository extends BaseRepository implements SourceRepositoryInterface
{
    protected $model;

    public function __construct(
        Source $model
    ){
        $this->model = $model;
    }

    public function getSourceById(int $id = 0, int $language_id = 0)
    {
        return $this->model->select([
            'sources.id',
            'sources.keyword',
            'sources.publish',
            \DB::raw('COALESCE(tb2.name, sources.name) as name'),
            \DB::raw('COALESCE(tb2.description, sources.description) as description'),
            'tb2.content',
            'tb2.meta_title',
            'tb2.meta_keyword',
            'tb2.meta_description',
            'tb2.canonical',
        ])
            ->leftJoin('source_language as tb2', function ($join) use ($language_id) {
                $join->on('tb2.source_id', '=', 'sources.id')
                    ->where('tb2.language_id', '=', $language_id);
            })
            ->with(['languages', 'customers'])
            ->where('sources.id', $id)
            ->first();
    }

}
