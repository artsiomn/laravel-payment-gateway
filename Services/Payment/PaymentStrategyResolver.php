<?php

namespace App\Services\Payment;

use App\Services\Payment\Contracts\PaymentStrategyInterface;
use App\Services\Payment\Exceptions\PaymentException;
use App\Services\Payment\Strategies\TinkoffPaymentStrategy;
use App\Services\Payment\Strategies\AlfaPaymentStrategy;

class PaymentStrategyResolver
{
    public function __construct(
        private TinkoffPaymentStrategy $tinkoff,
        private AlfaPaymentStrategy $alfa
    ) {}

    public function resolve(string $driver): PaymentStrategyInterface
    {
        return match ($driver) {
            'tinkoff' => $this->tinkoff,
            'alfa' => $this->alfa,
            default => throw new PaymentException("Unknown payment driver: {$driver}")
        };
    }
}