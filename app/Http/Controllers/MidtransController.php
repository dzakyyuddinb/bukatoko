<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    public function notification(Request $request, MidtransService $midtrans)
    {
        $data = $request->all();

        $expected = hash('sha512',
            ($data['order_id'] ?? '').($data['status_code'] ?? '').($data['gross_amount'] ?? '').config('midtrans.server_key'));

        if (! hash_equals($expected, $data['signature_key'] ?? '')) {
            return response()->json(['message' => 'invalid signature'], 403);
        }

        $order = Order::where('order_code', $data['order_id'])->firstOrFail();
        $midtrans->apply($order, $data);

        return response()->json(['message' => 'ok']);
    }
}
