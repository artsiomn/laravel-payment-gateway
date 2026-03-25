<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OrderService;
use App\Services\Payment\PaymentService;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
        private OrderService $orderService
    ) {}

    public function invoice(Request $request)
    {
        $request->validate([
            'provider' => 'required|string|in:tinkoff,alfa',
            'amount' => 'required|numeric|min:1',
            'transaction_id' => 'required|string',
        ]);

        $order = $this->orderService->createFromRequest($request);

        $url = $this->paymentService->create(
            $request->input('provider'),
            $order
        );

        return response()->json([
            'status' => 'success',
            'payment_url' => $url,
            'order_id' => $order->id,
        ]);
    }
}