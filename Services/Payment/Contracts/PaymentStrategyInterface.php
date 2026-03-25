<?php

namespace App\Services\Payment\Contracts;

use App\Models\Orders;

interface PaymentStrategyInterface
{
    public function createInvoice(Orders $order): string;

    public function cancel(Orders $order): void;

    public function handleCallback(array $data): void;
}