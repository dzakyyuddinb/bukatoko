<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
        Config::$curlOptions = [CURLOPT_HTTPHEADER => []];
        Config::$appendNotifUrl = null;
        Config::$overrideNotifUrl = null;
    }

    /** Buat / ambil snap token untuk pesanan. Hanya QRIS. */
    public function snapToken(Order $order): string
    {
        if ($order->snap_token) {
            return $order->snap_token;
        }

        $order->loadMissing('user', 'items');

        // Arahkan webhook Midtrans khusus transaksi BDR-* ke domain aplikasi ini (aman saat 1 akun dipakai >1 web)
        $notifUrl = route('midtrans.notification');
        if (str_starts_with($notifUrl, 'https://') && ! str_contains($notifUrl, 'localhost') && ! str_contains($notifUrl, '127.0.0.1')) {
            Config::$curlOptions = [CURLOPT_HTTPHEADER => []];
            Config::$overrideNotifUrl = $notifUrl;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $order->order_code,
                'gross_amount' => $order->total,
            ],
            'enabled_payments' => ['other_qris'],
            'callbacks' => [
                'finish' => route('orders.show', $order),
            ],
            'customer_details' => array_filter([
                'first_name' => $order->user->name,
                'email' => $order->user->email,
                'phone' => $order->user->phone,
            ]),
            'item_details' => $order->items->map(fn ($i) => [
                'id' => (string) ($i->service_price_id ?? 'QRIS-'.$i->id),
                'price' => $i->subtotal,
                'quantity' => 1,
                'name' => mb_substr($i->service_name.' - '.$i->price_label.' ('.(float) $i->qty.' '.$i->unit.')', 0, 50),
            ])->all(),
        ];

        $token = Snap::getSnapToken($params);

        $order->update(['snap_token' => $token]);
        Payment::firstOrCreate(
            ['midtrans_order_id' => $order->order_code],
            ['order_id' => $order->id, 'gross_amount' => $order->total, 'payment_type' => 'qris'],
        );

        return $token;
    }

    /** Ambil status terbaru dari Midtrans lalu terapkan ke pesanan. */
    public function sync(Order $order): void
    {
        $status = (array) Transaction::status($order->order_code);
        $this->apply($order, $status);
    }

    public function apply(Order $order, array $data): void
    {
        $tx = $data['transaction_status'] ?? null;
        $fraud = $data['fraud_status'] ?? 'accept';

        $payment = Payment::firstOrCreate(
            ['midtrans_order_id' => $order->order_code],
            ['order_id' => $order->id, 'gross_amount' => $order->total],
        );

        $payment->fill([
            'transaction_id' => $data['transaction_id'] ?? $payment->transaction_id,
            'payment_type' => 'qris',
            'transaction_status' => $tx,
            'raw_response' => $data,
        ]);

        if (in_array($tx, ['settlement', 'capture'], true) && $fraud === 'accept') {
            $payment->paid_at ??= now();
            if ($order->status === 'pending') {
                $order->update(['status' => 'paid', 'payment_status' => 'paid']);
            }
        } elseif (in_array($tx, ['expire'], true)) {
            if ($order->status === 'pending') {
                $order->update(['status' => 'cancelled', 'payment_status' => 'expired']);
            }
        } elseif (in_array($tx, ['deny', 'cancel', 'failure'], true)) {
            if ($order->status === 'pending') {
                $order->update(['status' => 'cancelled', 'payment_status' => 'failed']);
            }
        }

        $payment->save();
    }
}
