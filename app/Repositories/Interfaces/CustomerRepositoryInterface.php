<?php

namespace App\Repositories\Interfaces;

/**
 * Interface CustomerRepositoryInterface
 * @package App\Repositories\Interfaces
 */
interface CustomerRepositoryInterface
{
    public function findByCode($code);
    public function getMaxId();
}
