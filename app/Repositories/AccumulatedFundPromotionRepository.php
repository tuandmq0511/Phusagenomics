<?php

namespace App\Repositories;

use App\Models\AccumulatedFundPromotion;

class AccumulatedFundPromotionRepository extends BaseRepository
{
    protected $model;

    public function __construct(AccumulatedFundPromotion $model)
    {
        $this->model = $model;
    }

    public function getAccumulatedFundPromotionById(int $id = 0, int $language_id = 0)
    {
        return $this->model->select([
            'accumulated_fund_promotions.id',
            'accumulated_fund_promotions.code',
            'accumulated_fund_promotions.type',
            'accumulated_fund_promotions.value',
            'accumulated_fund_promotions.min_amount',
            'accumulated_fund_promotions.max_discount',
            'accumulated_fund_promotions.max_usage',
            'accumulated_fund_promotions.used_count',
            'accumulated_fund_promotions.start_date',
            'accumulated_fund_promotions.end_date',
            'accumulated_fund_promotions.is_active',
            \DB::raw('COALESCE(tb2.name, accumulated_fund_promotions.name) as name'),
            \DB::raw('COALESCE(tb2.description, accumulated_fund_promotions.description) as description'),
            'tb2.content',
            'tb2.meta_title',
            'tb2.meta_keyword',
            'tb2.meta_description',
            'tb2.canonical',
        ])
            ->leftJoin('accumulated_fund_promotion_language as tb2', function ($join) use ($language_id) {
                $join->on('tb2.accumulated_fund_promotion_id', '=', 'accumulated_fund_promotions.id')
                    ->where('tb2.language_id', '=', $language_id);
            })
            ->with('languages')
            ->where('accumulated_fund_promotions.id', $id)
            ->first();
    }
}
