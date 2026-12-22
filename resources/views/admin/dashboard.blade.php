@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-xl font-bold text-slate-900">Dashboard</h1>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.qris') }}" class="btn-accent btn-sm"><x-icon name="qr" class="h-4 w-4" /> QRIS</a>
        <a href="{{ route('admin.argo') }}" class="btn-primary btn-sm"><x-icon name="map-pin" class="h-4 w-4" /> Argo GPS</a>
        <a href="{{ route('home') }}" class="btn-outline btn-sm"><x-icon name="plus" class="h-4 w-4" /> Buat pesanan</a>
    </div>
</div>

<div class="grid grid-cols-2 gap-3 md:grid-cols-4">
    @foreach ([
        ['Total pesanan', $stats['orders'], 'text-brand-700'],
        ['Menunggu bayar', $stats['pending'], 'text-accent-600'],
        ['Pendapatan', 'Rp'.number_format($stats['revenue'], 0, ',', '.'), 'text-brand-700'],
        ['Customer', $stats['customers'], 'text-brand-700'],
    ] as [$l, $v, $c])
        <div class="card"><p class="text-xs text-slate-500">{{ $l }}</p><p class="mt-1 text-xl font-bold {{ $c }}">{{ $v }}</p></div>
    @endforeach
</div>

<h2 class="mb-2 mt-6 font-semibold text-slate-900">Pesanan terbaru</h2>
<div class="space-y-3">
    @forelse ($latest as $o)
        <a href="{{ route('admin.orders.show', $o) }}" class="card flex items-center justify-between gap-3 hover:border-brand-200">
            <div>
                <p class="font-semibold text-slate-900">{{ $o->order_code }}</p>
                <p class="text-xs text-slate-500">{{ $o->user->name }} &middot; {{ $o->created_at->format('d M H:i') }}</p>
                <p class="mt-1 text-sm font-bold text-brand-700">Rp{{ number_format($o->total, 0, ',', '.') }}</p>
            </div>
            @include('partials.status', ['status' => $o->status])
        </a>
    @empty
        <div class="card text-center text-sm text-slate-500">Belum ada pesanan.</div>
    @endforelse
</div>
@endsection
