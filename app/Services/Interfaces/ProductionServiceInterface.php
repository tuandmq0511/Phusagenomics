<?php

namespace App\Services\Interfaces;

interface ProductionServiceInterface
{
    public function paginate($request);
    public function create(array $params);
    public function findById(int $id);
    public function update(array $params);
    public function delete(int $id);
}

