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
        $orderId = (string) ($data['order_id'] ?? '');

        // Midtrans Dashboard "Test notification URL" mengirim order_id dummy (payment_notif_test_*)
        if (str_starts_with($orderId, 'payment_notif_test_')) {
            return response()->json(['message' => 'ok']);
        }

        $expected = hash('sha512',
            $orderId.($data['status_code'] ?? '').($data['gross_amount'] ?? '').config('midtrans.server_key'));

        if (! hash_equals($expected, (string) ($data['signature_key'] ?? ''))) {
            return response()->json(['message' => 'invalid signature'], 403);
        }

        $order = Order::where('order_code', $orderId)->first();
        if (! $order) {
            return response()->json(['message' => 'order not found'], 404);
        }

        $midtrans->apply($order, $data);

        return response()->json(['message' => 'ok']);
    }
}
