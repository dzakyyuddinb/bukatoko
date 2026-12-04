<?php

namespace App\Services;

use App\Models\ServicePrice;

class Cart
{
    private const KEY = 'cart';

    public function raw(): array
    {
        return session(self::KEY, []);
    }

    public function add(int $priceId, float $qty): void
    {
        $cart = $this->raw();
        $cart[$priceId] = ($cart[$priceId] ?? 0) + $qty;
        session([self::KEY => $cart]);
    }

    public function update(int $priceId, float $qty): void
    {
        $cart = $this->raw();
        if (isset($cart[$priceId])) {
            $cart[$priceId] = $qty;
            session([self::KEY => $cart]);
        }
    }

    public function remove(int $priceId): void
    {
        $cart = $this->raw();
        unset($cart[$priceId]);
        session([self::KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return count($this->raw());
    }

    /** @return array{lines: list<array{price: ServicePrice, qty: float|int, subtotal: int}>, total: int, needs_address: bool} */
    public function summary(): array
    {
        $ids = array_keys($this->raw());
        $prices = ServicePrice::with('service')->whereIn('id', $ids)->where('is_active', true)->get()->keyBy('id');

        $lines = [];
        $total = 0;
        $needsAddress = false;

        foreach ($this->raw() as $id => $qty) {
            $price = $prices->get($id);
            if (! $price || ! $price->service->is_active) {
                continue;
            }
            $subtotal = $price->calculate($qty);
            $total += $subtotal;
            $needsAddress = $needsAddress || $price->service->requires_address;
            $lines[] = compact('price', 'qty', 'subtotal');
        }

        return ['lines' => $lines, 'total' => $total, 'needs_address' => $needsAddress];
    }
}
