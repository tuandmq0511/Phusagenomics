<?php

namespace App\Repositories;

use App\Models\ChemicalSupply;

class ChemicalSupplyRepository extends BaseRepository
{
    protected $model;

    public function __construct(ChemicalSupply $model)
    {
        $this->model = $model;
    }

    public function getChemicalSupplyById(int $id = 0, int $language_id = 0)
    {
        return $this->model->select([
            'chemical_supplies.id',
            'chemical_supplies.price',
            'chemical_supplies.status',
            \DB::raw('COALESCE(tb2.name, chemical_supplies.name) as name'),
            \DB::raw('COALESCE(tb2.description, chemical_supplies.description) as description'),
            'tb2.content',
            'tb2.meta_title',
            'tb2.meta_keyword',
            'tb2.meta_description',
            'tb2.canonical',
        ])
            ->leftJoin('chemical_supply_language as tb2', function ($join) use ($language_id) {
                $join->on('tb2.chemical_supply_id', '=', 'chemical_supplies.id')
                    ->where('tb2.language_id', '=', $language_id);
            })
            ->with('languages')
            ->where('chemical_supplies.id', $id)
            ->first();
    }
}
