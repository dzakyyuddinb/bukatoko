@extends('layouts.app')
@section('title', 'Layanan')
@section('content')
<div class="mb-4">
    <h1 class="text-xl font-bold text-slate-900">
        @if (auth()->user()?->isAdmin())
            Kasir - buat pesanan
        @elseif (auth()->check())
            Halo, {{ auth()->user()->name }}
        @else
            Layanan BDR SYSTEM
        @endif
    </h1>
    <p class="text-sm text-slate-500">Pilih layanan, lalu tambahkan ke keranjang.</p>
</div>

<div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1">
    <a href="{{ route('home') }}" class="shrink-0 rounded-full border px-4 py-1.5 text-sm font-medium {{ ! $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600' }}">Semua</a>
    @foreach ($categories as $c)
        <a href="{{ route('home', ['kategori' => $c->slug]) }}"
           class="flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-1.5 text-sm font-medium {{ $active?->id === $c->id ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600' }}">
            <x-icon :name="$c->icon" class="h-4 w-4" /> {{ $c->name }}
        </a>
    @endforeach
</div>

@forelse ($groups as $group)
    <section class="mb-8">
        <h2 class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-brand-700">
            <x-icon :name="$group->icon" class="h-4 w-4 text-accent-500" /> {{ $group->name }}
        </h2>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($group->services as $service)
                @continue($service->activePrices->isEmpty())
                <form method="POST" action="{{ route('cart.add') }}" class="card space-y-3" data-service>
                    @csrf
                    <div>
                        <h3 class="font-semibold text-slate-900">{{ $service->name }}</h3>
                        @if ($service->description)<p class="text-sm text-slate-500">{{ $service->description }}</p>@endif
                    </div>

                    <div class="space-y-2">
                        @foreach ($service->activePrices as $p)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                <input type="radio" name="service_price_id" value="{{ $p->id }}" class="mt-1 accent-blue-600" required
                                       {{ $loop->first ? 'checked' : '' }}
                                       data-type="{{ $p->calc_type }}" data-price="{{ $p->price }}" data-free="{{ $p->free_km }}"
                                       data-extra="{{ $p->extra_price }}" data-unit="{{ $p->unit }}" data-step="{{ $p->step() }}">
                                <span class="text-sm">
                                    <span class="block font-medium text-slate-800">{{ $p->label }}</span>
                                    <span class="text-slate-500">{{ $p->describe() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="flex items-end gap-3">
                        <div class="w-32">
                            <label class="label"><span data-unit-label>Jumlah</span></label>
                            <input class="input" type="number" name="qty" value="1" min="1" step="1" inputmode="numeric" pattern="[0-9]*" required data-qty data-int>
                        </div>
                        <div class="flex-1 text-right">
                            <p class="text-xs text-slate-500">Estimasi</p>
                            <p class="text-lg font-bold text-brand-700" data-estimate>Rp0</p>
                        </div>
                    </div>
                    <button class="btn-accent w-full"><x-icon name="plus" class="h-4 w-4" /> Tambah ke keranjang</button>
                </form>
            @endforeach
        </div>
    </section>
@empty
    <div class="card text-center text-sm text-slate-500">Belum ada layanan tersedia.</div>
@endforelse

@push('scripts')
<script>
document.querySelectorAll('[data-service]').forEach(form => {
    const qty = form.querySelector('[data-qty]');
    const est = form.querySelector('[data-estimate]');
    const unitLabel = form.querySelector('[data-unit-label]');
    const fmt = n => 'Rp' + Math.round(n).toLocaleString('id-ID');

    function update() {
        const r = form.querySelector('input[name=service_price_id]:checked');
        if (!r) return;
        qty.step = r.dataset.step;
        unitLabel.textContent = r.dataset.unit === 'km' ? 'Jarak (km)' : 'Jumlah (' + r.dataset.unit + ')';
        const q = parseInt(qty.value) || 0;
        const price = parseFloat(r.dataset.price);
        let total = q * price;
        if (r.dataset.type === 'trip_km') {
            total = price + Math.max(0, q - parseFloat(r.dataset.free)) * parseFloat(r.dataset.extra);
        }
        est.textContent = fmt(total);
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
});
</script>
@endpush
@endsection

