<?php

namespace App\Services\Payment;

use App\Models\Orders;

class PaymentService
{
    public function __construct(
        private PaymentStrategyResolver $resolver
    ) {}

    public function create(string $driver, Orders $order): string
    {
        return $this->resolver
            ->resolve($driver)
            ->createInvoice($order);
    }

    public function cancel(string $driver, Orders $order): void
    {
        $this->resolver
            ->resolve($driver)
            ->cancel($order);
    }
}