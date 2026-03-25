<?php

namespace App\Services;

use App\Models\Orders;
use Illuminate\Http\Request;

class OrderService
{
    public function createFromRequest(Request $request): Orders
    {
        return Orders::firstOrCreate(
            ['transaction_id' => $request->transaction_id],
            [
                'amount' => $request->amount,
                'return_url' => $request->return_url,
            ]
        );
    }
}