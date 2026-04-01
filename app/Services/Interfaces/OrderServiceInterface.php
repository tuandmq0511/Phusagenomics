<?php

namespace App\Services\Interfaces;

/**
 * Interface AttributeServiceInterface
 * @package App\Services\Interfaces
 */
interface OrderServiceInterface
{
    public function paginate($request);
    public function createOrder($request);
    public function update($request);
    public function updatePaymentOnline($payload, $order);
}
