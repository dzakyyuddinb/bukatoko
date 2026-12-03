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

        $isAdmin = auth()->user()?->isAdmin() ?? false;

        return view('checkout', $summary + [
            'customers' => $isAdmin ? User::where('role', 'customer')->orderBy('name')->get() : collect(),
            'guestProfile' => session('guest_profile', []),
        ]);
    }

    public function store(Request $request, Cart $cart, OrderService $orders)
    {
        $summary = $cart->summary();
        if (empty($summary['lines'])) {
            return redirect()->route('cart');
        }

        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;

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

        if ($isAdmin) {
            $rules += [
                'customer_mode' => 'required|in:existing,new',
                'customer_id' => 'required_if:customer_mode,existing|nullable|exists:users,id',
                'new_name' => 'required_if:customer_mode,new|nullable|string|max:255',
                'new_phone' => 'required_if:customer_mode,new|nullable|string|max:20',
            ];
        } elseif (! $user) {
            $rules += [
                'customer_name' => 'required|string|max:255',
                'customer_phone' => 'required|string|max:20',
            ];
        }

        $data = $request->validate($rules);

        if ($isAdmin) {
            $customer = $data['customer_mode'] === 'existing'
                ? User::where('role', 'customer')->findOrFail($data['customer_id'])
                : User::create([
                    'name' => $data['new_name'],
                    'phone' => $data['new_phone'],
                    'password' => Str::random(24),
                    'role' => 'customer',
                ]);
        } elseif ($user) {
            $customer = $user;
        } else {
            $name = trim($data['customer_name']);
            $phone = trim($data['customer_phone']);

            $customer = User::where('role', 'customer')
                ->whereNull('email')
                ->where('phone', $phone)
                ->first();

            if ($customer) {
                $customer->update(['name' => $name]);
            } else {
                $customer = User::create([
                    'name' => $name,
                    'phone' => $phone,
                    'password' => Str::random(24),
                    'role' => 'customer',
                ]);
            }

            session(['guest_profile' => ['name' => $name, 'phone' => $phone]]);
        }

        $order = $orders->create($customer, $isAdmin ? $user : null, $cart, $data);

        if (! $user) {
            $guestOrders = session('guest_orders', []);
            $guestOrders[] = $order->id;
            session(['guest_orders' => array_values(array_unique($guestOrders))]);
        }

        return redirect()->route($isAdmin ? 'admin.orders.show' : 'orders.show', $order);
    }

    public function index(Request $request)
    {
        $user = $request->user();

        // Jika Midtrans Finish Redirect membawa ?order_id=BDR-... dan milik sesi ini, langsung buka detailnya
        if ($code = $request->query('order_id')) {
            $target = Order::where('order_code', $code)->first();
            if ($target && $this->canAccessOrder($request, $target, allowAdmin: true)) {
                return redirect()->route($user?->isAdmin() ? 'admin.orders.show' : 'orders.show', $target);
            }
        }

        $orders = $user
            ? $user->orders()->latest()->paginate(10)
            : Order::whereIn('id', session('guest_orders', []))->latest()->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($this->canAccessOrder($request, $order, allowAdmin: false), 404);

        return view('orders.show', ['order' => $order->load('items', 'payment', 'rideTrack')]);
    }

    /** Dipakai customer (tamu / login) maupun admin untuk membuka Snap QRIS. */
    public function pay(Request $request, Order $order, MidtransService $midtrans)
    {
        abort_unless($this->canAccessOrder($request, $order, allowAdmin: true), 404);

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
        abort_unless($this->canAccessOrder($request, $order, allowAdmin: true), 404);

        try {
            $midtrans->sync($order);
            $msg = ['success', 'Status pembayaran diperbarui.'];
        } catch (\Throwable $e) {
            $msg = ['error', 'Pembayaran belum tercatat di Midtrans.'];
        }

        return redirect()->route($request->user()?->isAdmin() ? 'admin.orders.show' : 'orders.show', $order)->with(...$msg);
    }

    private function canAccessOrder(Request $request, Order $order, bool $allowAdmin): bool
    {
        $user = $request->user();
        if ($user) {
            if ($allowAdmin && $user->isAdmin()) {
                return true;
            }

            return $order->user_id === $user->id;
        }

        return in_array($order->id, session('guest_orders', []), true);
    }
}
