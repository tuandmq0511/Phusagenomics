<?php

namespace App\Repositories\Interfaces;

/**
 * Interface ProductVariantServiceInterface
 * @package App\Services\Interfaces
 */
interface ProductVariantRepositoryInterface extends BaseRepositoryInterface
{
    public function findVariant($code, $productId, $languageId);
}
