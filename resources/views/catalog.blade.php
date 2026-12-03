@extends('layouts.app')
@section('title', $active ? $active->name : 'Layanan')
@section('content')
@if (! $active)
    {{-- Halaman Utama: 1 card per kategori --}}
    <div class="mb-5">
        <h1 class="text-xl font-bold text-slate-900">
            @if (auth()->user()?->isAdmin())
                Kasir - pilih kategori layanan
            @elseif (auth()->check())
                Halo, {{ auth()->user()->name }}
            @else
                Layanan BDR SYSTEM
            @endif
        </h1>
        <p class="text-sm text-slate-500">Pilih kategori untuk melihat detail layanan dan harga.</p>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($categories as $c)
            @php
                $allPrices = $c->services->flatMap->activePrices;
                $cheapest = $allPrices->sortBy('price')->first();
                $serviceNames = $c->services->pluck('name')->implode(' · ');
            @endphp
            <a href="{{ route('home', ['kategori' => $c->slug]) }}"
               class="card group flex items-center gap-4 transition hover:border-brand-300 hover:shadow-md">
                <span class="grid h-13 w-13 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                    <x-icon :name="$c->icon" class="h-7 w-7" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="font-bold text-slate-900">{{ $c->name }}</h2>
                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $serviceNames }}</p>
                    @if ($cheapest)
                        <p class="mt-1.5 text-sm font-semibold text-accent-600">
                            Mulai Rp{{ number_format($cheapest->price, 0, ',', '.') }}/{{ $cheapest->calc_type === 'trip_km' ? 'trip' : $cheapest->unit }}
                        </p>
                    @endif
                </div>
                <x-icon name="chevron-right" class="h-5 w-5 shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-brand-600" />
            </a>
        @empty
            <div class="card text-center text-sm text-slate-500">Belum ada layanan tersedia.</div>
        @endforelse
    </div>
@else
    {{-- Detail Layanan per Kategori --}}
    <div class="mb-4">
        <a href="{{ route('home') }}" class="mb-2 inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700">
            <x-icon name="arrow-left" class="h-4 w-4" /> Semua kategori
        </a>
        <div class="flex items-center gap-2.5">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-600">
                <x-icon :name="$active->icon" class="h-5 w-5" />
            </span>
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ $active->name }}</h1>
                <p class="text-xs text-slate-500">Pilih layanan dan jumlah, lalu tambahkan ke keranjang.</p>
            </div>
        </div>
    </div>

    <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1">
        @foreach ($categories as $c)
            <a href="{{ route('home', ['kategori' => $c->slug]) }}"
               class="flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-1.5 text-sm font-medium {{ $active->id === $c->id ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600' }}">
                <x-icon :name="$c->icon" class="h-4 w-4" /> {{ $c->name }}
            </a>
        @endforeach
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($active->services as $service)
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
@endif
@endsection
