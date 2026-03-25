<?php

namespace App\Services\Payment\Strategies;

use App\Models\Orders;
use App\Models\Transactions;
use Illuminate\Support\Facades\Http;
use App\Services\Payment\Contracts\PaymentStrategyInterface;
use App\Services\Payment\Exceptions\PaymentException;

class TinkoffPaymentStrategy implements PaymentStrategyInterface
{
    private string $terminalKey = 'YOUR_TERMINAL_KEY';
    private string $password = 'YOUR_PASSWORD';

    public function createInvoice(Orders $order): string
    {
        $data = [
            "TerminalKey" => $this->terminalKey,
            "Amount" => $order->amount * 100,
            "OrderId" => $order->id,
            "Description" => 'Заказ №' . $order->transaction_id,
            "Password" => $this->password,
        ];

        $data['Token'] = $this->generateToken($data);
        unset($data['Password']);

        $response = Http::post('https://securepay.tinkoff.ru/v2/Init', $data)->json();

        if (!isset($response['PaymentURL'])) {
            throw new PaymentException('Tinkoff invoice creation failed');
        }

        $order->update([
            'payment_url' => $response['PaymentURL'],
            'payment_id' => $response['PaymentId'] ?? null,
        ]);

        return $response['PaymentURL'];
    }

    public function cancel(Orders $order): void
    {
        if (!$order->payment_id) {
            throw new PaymentException('Payment ID not found for cancel');
        }

        $data = [
            "TerminalKey" => $this->terminalKey,
            "PaymentId" => $order->payment_id,
            "Password" => $this->password,
        ];

        $data['Token'] = $this->generateToken($data);
        unset($data['Password']);

        $response = Http::post('https://securepay.tinkoff.ru/v2/Cancel', $data)->json();

        if (!isset($response['Success']) || !$response['Success']) {
            throw new PaymentException('Tinkoff cancel failed');
        }
    }

    public function handleCallback(array $data): void
    {
        Transactions::create([
            'response' => json_encode($data)
        ]);

        if (
            !isset($data['OrderId'], $data['Status'], $data['TerminalKey']) ||
            $data['TerminalKey'] !== $this->terminalKey
        ) {
            return;
        }

        $order = Orders::find($data['OrderId']);

        if (!$order) {
            return;
        }

        if ($data['Status'] === 'CONFIRMED' && $order->status != 1) {
            $order->update([
                'status' => 1,
                'payment_return_data' => json_encode($data)
            ]);

            $this->notifyExternalServices($order);
        }
    }

    private function generateToken(array $data): string
    {
        ksort($data);
        return hash('sha256', implode('', array_values($data)));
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