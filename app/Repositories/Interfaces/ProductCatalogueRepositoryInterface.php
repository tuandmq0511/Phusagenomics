<?php

namespace App\Repositories\Interfaces;

/**
 * Interface ProductServiceInterface
 * @package App\Services\Interfaces
 */
interface ProductCatalogueRepositoryInterface
{
    // public getLatestPostCatalogues(int $id = 0, $language_id = 0);
    public function getAllPublishedCatalogues($language_id = 1);
}