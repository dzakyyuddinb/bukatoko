<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function create(User $customer, ?User $creator, Cart $cart, array $data): Order
    {
        $summary = $cart->summary();
        abort_if(empty($summary['lines']), 422, 'Keranjang kosong.');

        return DB::transaction(function () use ($customer, $creator, $cart, $data, $summary) {
            $order = Order::create([
                'order_code' => 'BDR-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
                'user_id' => $customer->id,
                'created_by' => $creator?->id,
                'total' => $summary['total'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($summary['lines'] as $line) {
                $price = $line['price'];
                $order->items()->create([
                    'service_id' => $price->service_id,
                    'service_price_id' => $price->id,
                    'service_name' => $price->service->name,
                    'price_label' => $price->label,
                    'unit' => $price->unit,
                    'qty' => $line['qty'],
                    'unit_price' => $price->unitPriceFor($line['qty']),
                    'subtotal' => $line['subtotal'],
                    'options' => ['pickup_address' => $data['addresses'][$price->id]['pickup'] ?? null, 'destination_address' => $data['addresses'][$price->id]['destination'] ?? null, 'calc_type' => $price->calc_type, 'price' => $price->price, 'free_km' => $price->free_km, 'extra_price' => $price->extra_price],
                ]);
            }

            $cart->clear();

            return $order;
        });
    }
}
