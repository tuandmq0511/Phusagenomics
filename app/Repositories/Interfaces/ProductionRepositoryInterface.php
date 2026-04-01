<?php

namespace App\Repositories\Interfaces;

interface ProductionRepositoryInterface
{
    public function paginate(array $params);
    public function create(array $params);
    public function findById(int $id);
    public function update(int $id, array $params);
    public function delete(int $id);
}


