<?php

namespace App\Services\Payment\Strategies;

use App\Models\Orders;
use App\Models\Transactions;
use Illuminate\Support\Facades\Http;
use App\Services\Payment\Contracts\PaymentStrategyInterface;
use App\Services\Payment\Exceptions\PaymentException;

class AlfaPaymentStrategy implements PaymentStrategyInterface
{
    private string $gateway = 'https://payment.alfabank.ru/payment/rest';
    private string $username = 'YOUR_USERNAME';
    private string $password = 'YOUR_PASSWORD';

    public function createInvoice(Orders $order): string
    {
        $response = Http::asForm()->post(
            $this->gateway . '/register.do',
            [
                'userName' => $this->username,
                'password' => $this->password,
                'orderNumber' => $order->id,
                'amount' => $order->amount * 100,
                'returnUrl' => route('cart.success', $order->order_uuid),
                'failUrl' => route('cart.failed'),
            ]
        )->json();

        if (!isset($response['formUrl'])) {
            throw new PaymentException('Alfa invoice creation failed');
        }

        $order->update([
            'payment_url' => $response['formUrl'],
            'payment_id' => $response['orderId'] ?? null,
        ]);

        return $response['formUrl'];
    }

    public function cancel(Orders $order): void
    {
        if (!$order->payment_id) {
            throw new PaymentException('Payment ID not found for cancel');
        }

        $response = Http::asForm()->post(
            $this->gateway . '/decline.do',
            [
                'userName' => $this->username,
                'password' => $this->password,
                'orderId' => $order->payment_id,
            ]
        )->json();

        if (!isset($response['errorCode']) || $response['errorCode'] != 0) {
            throw new PaymentException('Alfa cancel failed');
        }
    }

    public function handleCallback(array $data): void
    {
        Transactions::create([
            'response' => json_encode($data)
        ]);

        if (!isset($data['orderNumber'])) {
            return;
        }

        $order = Orders::find($data['orderNumber']);

        if (!$order) {
            return;
        }

        if (
            $data['operation'] === 'deposited' &&
            $data['status'] == 1 &&
            $order->status != 1
        ) {
            $order->update([
                'status' => 1,
                'payment_return_data' => json_encode($data)
            ]);

            $this->notifyExternalServices($order);
        }
    }

    private function notifyExternalServices(Orders $order): void
    {
        $urls = [
            'S1' => 'https://site1.com/checkout/payment.result',
            'S2' => 'https://site2.com/checkout/payment.result',
        ];

        if (isset($urls[$order->service_prefix])) {
            Http::withHeaders([
                'ORDER-ID' => $order->transaction_id
            ])->post($urls[$order->service_prefix]);
        }
    }
}