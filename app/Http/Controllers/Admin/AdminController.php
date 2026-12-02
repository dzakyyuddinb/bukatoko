<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'stats' => [
                'orders' => Order::count(),
                'pending' => Order::where('status', 'pending')->count(),
                'revenue' => Order::whereIn('status', ['paid', 'processing', 'done'])->sum('total'),
                'customers' => User::where('role', 'customer')->count(),
            ],
            'latest' => Order::with('user')->latest()->take(8)->get(),
        ]);
    }

    // ---------- Kategori ----------
    public function categories()
    {
        return view('admin.categories', ['categories' => Category::withCount('services')->orderBy('id')->get()]);
    }

    public function categoryStore(Request $request)
    {
        $data = $this->categoryData($request);
        Category::create($data);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function categoryUpdate(Request $request, Category $category)
    {
        $category->update($this->categoryData($request, $category));

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function categoryDestroy(Category $category)
    {
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    private function categoryData(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'icon' => ['required', Rule::in(Category::ICONS)],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $slug = Str::slug($data['name']);
        $i = 1;
        while (Category::where('slug', $slug)->when($category, fn ($q) => $q->where('id', '!=', $category->id))->exists()) {
            $slug = Str::slug($data['name']).'-'.++$i;
        }
        $data['slug'] = $slug;

        return $data;
    }

    // ---------- Layanan ----------
    public function services()
    {
        return view('admin.services', [
            'services' => Service::with('category', 'prices')->orderBy('category_id')->orderBy('id')->get(),
        ]);
    }

    public function serviceForm(?Service $service = null)
    {
        return view('admin.service-form', [
            'service' => $service ?? new Service(['is_active' => true]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function serviceStore(Request $request)
    {
        $service = Service::create($this->serviceData($request));

        return redirect()->route('admin.services.edit', $service)->with('success', 'Layanan dibuat. Tambahkan harga di bawah.');
    }

    public function serviceUpdate(Request $request, Service $service)
    {
        $service->update($this->serviceData($request));

        return back()->with('success', 'Layanan diperbarui.');
    }

    public function serviceDestroy(Service $service)
    {
        $service->delete();

        return redirect()->route('admin.services')->with('success', 'Layanan dihapus.');
    }

    private function serviceData(Request $request): array
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
        ]);
        $data['requires_address'] = $request->boolean('requires_address');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    // ---------- Harga ----------
    public function priceStore(Request $request, Service $service)
    {
        $service->prices()->create($this->priceData($request));

        return back()->with('success', 'Harga ditambahkan.');
    }

    public function priceUpdate(Request $request, ServicePrice $price)
    {
        $price->update($this->priceData($request));

        return back()->with('success', 'Harga diperbarui.');
    }

    public function priceDestroy(ServicePrice $price)
    {
        $price->delete();

        return back()->with('success', 'Harga dihapus.');
    }

    private function priceData(Request $request): array
    {
        $data = $request->validate([
            'label' => 'required|string|max:100',
            'calc_type' => 'required|in:per_unit,trip_km',
            'price' => 'required|integer|min:0',
            'unit' => 'required|string|max:20',
            'free_km' => 'nullable|required_if:calc_type,trip_km|numeric|min:0',
            'extra_price' => 'nullable|required_if:calc_type,trip_km|integer|min:0',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        if ($data['calc_type'] === 'per_unit') {
            $data['free_km'] = $data['extra_price'] = null;
        } else {
            $data['unit'] = 'km';
        }

        return $data;
    }

    // ---------- Pesanan ----------
    public function orders(Request $request)
    {
        $orders = Order::with('user')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.orders', compact('orders'));
    }

    public function orderShow(Order $order)
    {
        return view('admin.order-show', ['order' => $order->load('items', 'user', 'creator', 'payment', 'rideTrack')]);
    }

    public function orderUpdate(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order->update($data);

        return back()->with('success', 'Status pesanan diperbarui.');
    }
}
