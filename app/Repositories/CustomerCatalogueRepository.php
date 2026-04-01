<?php

namespace App\Repositories;

use App\Models\CustomerCatalogue;
use App\Repositories\Interfaces\CustomerCatalogueRepositoryInterface;
use App\Repositories\BaseRepository;

/**
 * Class CustomerService
 * @package App\Services
 */
class CustomerCatalogueRepository extends BaseRepository implements CustomerCatalogueRepositoryInterface
{
    protected $model;

    public function __construct(
        CustomerCatalogue $model
    ){
        $this->model = $model;
    }

    public function getCustomerCatalogueById(int $id = 0, int $language_id = 0)
    {
        return $this->model->select([
            'customer_catalogues.id',
            'customer_catalogues.publish',
            'customer_catalogues.debt_payment_days',
            \DB::raw('COALESCE(tb2.name, customer_catalogues.name) as name'),
            \DB::raw('COALESCE(tb2.description, customer_catalogues.description) as description'),
            'tb2.content',
            'tb2.meta_title',
            'tb2.meta_keyword',
            'tb2.meta_description',
            'tb2.canonical',
        ])
            ->leftJoin('customer_catalogue_language as tb2', function ($join) use ($language_id) {
                $join->on('tb2.customer_catalogue_id', '=', 'customer_catalogues.id')
                    ->where('tb2.language_id', '=', $language_id);
            })
            ->with(['languages', 'customers'])
            ->where('customer_catalogues.id', $id)
            ->first();
    }
}
