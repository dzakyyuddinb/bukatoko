<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RideTrack;
use App\Models\ServicePrice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ArgoController extends Controller
{
    public function index()
    {
        $prices = ServicePrice::with('service')
            ->where('is_active', true)
            ->whereHas('service', fn ($q) => $q->where('is_active', true)->where('requires_address', true))
            ->orderBy('service_id')
            ->orderBy('id')
            ->get();

        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $activeSetup = session('argo_setup');

        return view('admin.argo', compact('prices', 'customers', 'activeSetup'));
    }

    public function start(Request $request)
    {
        $data = $request->validate([
            'service_price_id' => 'required|exists:service_prices,id',
            'customer_mode' => 'required|in:existing,new',
            'customer_id' => 'required_if:customer_mode,existing|nullable|exists:users,id',
            'new_name' => 'required_if:customer_mode,new|nullable|string|max:255',
            'new_phone' => 'required_if:customer_mode,new|nullable|string|max:20',
            'pickup_address' => 'nullable|string|max:500',
            'destination_address' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
        ]);

        $price = ServicePrice::with('service')->findOrFail($data['service_price_id']);
        abort_unless($price->is_active && $price->service->is_active, 404);

        if ($data['customer_mode'] === 'existing') {
            User::where('role', 'customer')->findOrFail($data['customer_id']);
        }

        session(['argo_setup' => $data]);
        session()->flash('argo_fresh', true);

        return redirect()->route('admin.argo.record');
    }

    public function record()
    {
        $setup = session('argo_setup');
        if (! is_array($setup) || empty($setup['service_price_id'])) {
            return redirect()->route('admin.argo')->with('error', 'Pilih kendaraan, tarif, dan pelanggan terlebih dahulu.');
        }

        $price = ServicePrice::with('service')->find($setup['service_price_id']);
        if (! $price || ! $price->is_active || ! $price->service->is_active) {
            session()->forget('argo_setup');

            return redirect()->route('admin.argo')->with('error', 'Tarif layanan sudah tidak aktif.');
        }

        $customerName = $setup['customer_mode'] === 'existing'
            ? (User::where('role', 'customer')->find($setup['customer_id'])?->name ?? 'Customer')
            : ($setup['new_name'] ?? 'Pelanggan baru');

        return view('admin.argo-record', compact('setup', 'price', 'customerName'));
    }

    public function complete(Request $request)
    {
        $setup = session('argo_setup', []);
        $merged = array_merge($setup, array_filter($request->all(), fn ($v) => $v !== null && $v !== ''));
        $request->merge($merged);

        $data = $request->validate([
            'service_price_id' => 'required|exists:service_prices,id',
            'customer_mode' => 'required|in:existing,new',
            'customer_id' => 'required_if:customer_mode,existing|nullable|exists:users,id',
            'new_name' => 'required_if:customer_mode,new|nullable|string|max:255',
            'new_phone' => 'required_if:customer_mode,new|nullable|string|max:20',
            'pickup_address' => 'nullable|string|max:500',
            'destination_address' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
            'started_at' => 'nullable|date',
            'duration_seconds' => 'required|integer|min:0|max:86400',
            'route_points' => 'required|string',
            'action' => 'nullable|in:pay,save',
        ]);

        $price = ServicePrice::with('service')->findOrFail($data['service_price_id']);
        abort_unless($price->is_active && $price->service->is_active, 404);

        $rawPoints = json_decode($data['route_points'], true);
        if (! is_array($rawPoints)) {
            return back()->withErrors(['route_points' => 'Data rute GPS tidak valid.'])->withInput();
        }

        $points = [];
        foreach ($rawPoints as $pt) {
            if (! is_array($pt) || count($pt) < 2 || ! is_numeric($pt[0]) || ! is_numeric($pt[1])) {
                continue;
            }
            $lat = round((float) $pt[0], 6);
            $lng = round((float) $pt[1], 6);
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                continue;
            }
            $points[] = isset($pt[2]) && is_numeric($pt[2]) ? [$lat, $lng, (int) $pt[2]] : [$lat, $lng];
        }

        if (count($points) === 0) {
            return back()->withErrors(['route_points' => 'Belum ada titik GPS yang terekam. Pastikan izin lokasi aktif.'])->withInput();
        }

        // Batasi jumlah titik tersimpan agar JSON tetap ringan
        $maxPoints = 1500;
        if (count($points) > $maxPoints) {
            $step = (count($points) - 1) / ($maxPoints - 1);
            $sampled = [];
            for ($i = 0; $i < $maxPoints; $i++) {
                $sampled[] = $points[(int) round($i * $step)];
            }
            $points = $sampled;
        }

        $distanceKm = RideTrack::computeDistanceKm($points);
        $total = $price->calculate($distanceKm);

        if ($total < 1) {
            return back()->withErrors(['route_points' => 'Jarak masih 0 km sehingga total biaya Rp0. Rekam perjalanan terlebih dahulu.'])->withInput();
        }

        $order = DB::transaction(function () use ($request, $data, $price, $points, $distanceKm, $total) {
            $customer = $data['customer_mode'] === 'existing'
                ? User::where('role', 'customer')->findOrFail($data['customer_id'])
                : User::create([
                    'name' => $data['new_name'],
                    'phone' => $data['new_phone'],
                    'password' => Str::random(24),
                    'role' => 'customer',
                ]);

            $order = Order::create([
                'order_code' => 'BDR-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
                'user_id' => $customer->id,
                'created_by' => $request->user()->id,
                'total' => $total,
                'notes' => $data['notes'] ?: null,
            ]);

            $order->items()->create([
                'service_id' => $price->service_id,
                'service_price_id' => $price->id,
                'service_name' => $price->service->name,
                'price_label' => $price->label,
                'unit' => $price->unit,
                'qty' => $distanceKm,
                'unit_price' => $price->unitPriceFor($distanceKm),
                'subtotal' => $total,
                'options' => [
                    'pickup_address' => $data['pickup_address'] ?: null,
                    'destination_address' => $data['destination_address'] ?: null,
                    'tracked_by_argo' => true,
                    'calc_type' => $price->calc_type,
                    'price' => $price->price,
                    'free_km' => $price->free_km,
                    'extra_price' => $price->extra_price,
                ],
            ]);

            $first = $points[0];
            $last = $points[count($points) - 1];

            RideTrack::create([
                'order_id' => $order->id,
                'service_price_id' => $price->id,
                'driver_id' => $request->user()->id,
                'status' => 'completed',
                'distance_km' => $distanceKm,
                'duration_seconds' => (int) $data['duration_seconds'],
                'start_lat' => $first[0],
                'start_lng' => $first[1],
                'end_lat' => $last[0],
                'end_lng' => $last[1],
                'route_points' => $points,
                'started_at' => ! empty($data['started_at']) ? Carbon::parse($data['started_at']) : now()->subSeconds((int) $data['duration_seconds']),
                'ended_at' => now(),
            ]);

            return $order;
        });

        session()->forget('argo_setup');
        session()->flash('argo_clear', true);

        if (($data['action'] ?? 'pay') === 'pay') {
            return redirect()->route('orders.pay', $order);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Perjalanan Argo berhasil dicatat.');
    }
}
