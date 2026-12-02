<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\Cart;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function checkout(Cart $cart)
    {
        $summary = $cart->summary();
        if (empty($summary['lines'])) {
            return redirect()->route('cart')->with('error', 'Keranjang masih kosong.');
        }

        return view('checkout', $summary + [
            'customers' => auth()->user()->isAdmin() ? User::where('role', 'customer')->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(Request $request, Cart $cart, OrderService $orders)
    {
        $summary = $cart->summary();
        if (empty($summary['lines'])) {
            return redirect()->route('cart');
        }

        $user = $request->user();
        $rules = [
            'notes' => 'nullable|string|max:500',
        ];
        foreach ($summary['lines'] as $l) {
            if ($l['price']->service->requires_address) {
                $id = $l['price']->id;
                $rules["addresses.$id.pickup"] = 'required|string|max:500';
                $rules["addresses.$id.destination"] = 'required|string|max:500';
            }
        }

        if ($user->isAdmin()) {
            $rules += [
                'customer_mode' => 'required|in:existing,new',
                'customer_id' => 'required_if:customer_mode,existing|nullable|exists:users,id',
                'new_name' => 'required_if:customer_mode,new|nullable|string|max:255',
                'new_phone' => 'required_if:customer_mode,new|nullable|string|max:20',
            ];
        }

        $data = $request->validate($rules);

        $customer = $user;
        if ($user->isAdmin()) {
            $customer = $data['customer_mode'] === 'existing'
                ? User::where('role', 'customer')->findOrFail($data['customer_id'])
                : User::create([
                    'name' => $data['new_name'],
                    'phone' => $data['new_phone'],
                    'password' => Str::random(24),
                    'role' => 'customer',
                ]);
        }

        $order = $orders->create($customer, $user->isAdmin() ? $user : null, $cart, $data);

        return redirect()->route($user->isAdmin() ? 'admin.orders.show' : 'orders.show', $order);
    }

    public function index(Request $request)
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()->latest()->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('orders.show', ['order' => $order->load('items', 'payment', 'rideTrack')]);
    }

    /** Dipakai customer maupun admin untuk membuka Snap QRIS. */
    public function pay(Request $request, Order $order, MidtransService $midtrans)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $order->user_id === $user->id, 404);

        if (! $order->isPayable()) {
            return back()->with('error', 'Pesanan ini tidak dapat dibayar.');
        }

        return view('orders.pay', [
            'order' => $order,
            'snapToken' => $midtrans->snapToken($order),
        ]);
    }

    public function checkStatus(Request $request, Order $order, MidtransService $midtrans)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $order->user_id === $user->id, 404);

        try {
            $midtrans->sync($order);
            $msg = ['success', 'Status pembayaran diperbarui.'];
        } catch (\Throwable $e) {
            $msg = ['error', 'Pembayaran belum tercatat di Midtrans.'];
        }

        return redirect()->route($user->isAdmin() ? 'admin.orders.show' : 'orders.show', $order)->with(...$msg);
    }
}
