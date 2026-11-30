@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
<h1 class="mb-4 text-xl font-bold text-slate-900">Keranjang</h1>

@if (empty($lines))
    <div class="card py-10 text-center">
        <x-icon name="cart" class="mx-auto h-10 w-10 text-slate-300" />
        <p class="mt-2 text-sm text-slate-500">Keranjang masih kosong.</p>
        <a href="{{ route('home') }}" class="btn-primary mt-4">Lihat layanan</a>
    </div>
@else
    <div class="space-y-3">
        @foreach ($lines as $l)
            @php $p = $l['price']; @endphp
            <div class="card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $p->service->name }}</p>
                        <p class="text-sm text-slate-500">{{ $p->label }} &middot; {{ $p->describe() }}</p>
                    </div>
                    <form method="POST" action="{{ route('cart.remove', $p->id) }}">
                        @csrf @method('DELETE')
                        <button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Hapus"><x-icon name="trash" class="h-5 w-5" /></button>
                    </form>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <form method="POST" action="{{ route('cart.update', $p->id) }}" class="flex items-center gap-2">
                        @csrf @method('PATCH')
                        <input class="input w-24" type="number" name="qty" value="{{ (int) $l['qty'] }}" min="1" inputmode="numeric" data-int step="{{ $p->step() }}">
                        <span class="text-sm text-slate-500">{{ $p->unit }}</span>
                        <button class="btn-outline btn-sm">Ubah</button>
                    </form>
                    <p class="font-bold text-brand-700">Rp{{ number_format($l['subtotal'], 0, ',', '.') }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mt-4 flex items-center justify-between">
        <span class="text-sm text-slate-500">Total</span>
        <span class="text-xl font-bold text-brand-700">Rp{{ number_format($total, 0, ',', '.') }}</span>
    </div>
    <div class="mt-4 grid grid-cols-2 gap-3">
        <a href="{{ route('home') }}" class="btn-outline">Tambah lagi</a>
        <a href="{{ route('checkout') }}" class="btn-accent">{{ auth()->check() ? 'Checkout' : 'Masuk untuk Checkout' }}</a>
    </div>
@endif
@endsection

