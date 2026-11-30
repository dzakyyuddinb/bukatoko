<?php

namespace App\Http\Controllers;

use App\Models\ServicePrice;
use App\Services\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        return view('cart', $cart->summary());
    }

    public function add(Request $request, Cart $cart)
    {
        $data = $request->validate([
            'service_price_id' => 'required|exists:service_prices,id',
            'qty' => 'required|integer|min:1|max:100000',
        ]);

        $price = ServicePrice::with('service')->findOrFail($data['service_price_id']);
        abort_unless($price->is_active && $price->service->is_active, 404);

        $qty = (int) $data['qty'];

        $cart->add($price->id, $qty);

        return back()->with('success', $price->service->name.' ditambahkan ke keranjang.');
    }

    public function update(Request $request, Cart $cart, int $id)
    {
        $data = $request->validate(['qty' => 'required|integer|min:1|max:100000']);
        $cart->update($id, (int) $data['qty']);

        return back();
    }

    public function remove(Cart $cart, int $id)
    {
        $cart->remove($id);

        return back();
    }
}
