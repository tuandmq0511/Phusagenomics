<?php

namespace App\Repositories\Interfaces;

/**
 * Interface PromotionServiceInterface
 * @package App\Services\Interfaces
 */
interface PromotionRepositoryInterface extends BaseRepositoryInterface
{
    public function findPromotionByVariantUuid($uuid = '');
    public function getPromotionByCartTotal();
    public function getAvailableVouchers();
    public function findByCode($code);
}
