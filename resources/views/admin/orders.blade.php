@extends('layouts.app')
@section('title', 'Pesanan')
@section('content')
<h1 class="mb-3 text-xl font-bold text-slate-900">Pesanan</h1>

<div class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4">
    <a href="{{ route('admin.orders') }}" class="shrink-0 rounded-full border px-4 py-1.5 text-sm {{ ! request('status') ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 text-slate-600' }}">Semua</a>
    @foreach (\App\Models\Order::STATUS_LABELS as $k => $l)
        <a href="{{ route('admin.orders', ['status' => $k]) }}" class="shrink-0 rounded-full border px-4 py-1.5 text-sm {{ request('status') === $k ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 text-slate-600' }}">{{ $l }}</a>
    @endforeach
</div>

<div class="space-y-3">
    @forelse ($orders as $o)
        <a href="{{ route('admin.orders.show', $o) }}" class="card flex items-center justify-between gap-3 hover:border-brand-200">
            <div>
                <p class="font-semibold text-slate-900">{{ $o->order_code }}</p>
                <p class="text-xs text-slate-500">{{ $o->user->name }} &middot; {{ $o->created_at->format('d M Y H:i') }}</p>
                <p class="mt-1 text-sm font-bold text-brand-700">Rp{{ number_format($o->total, 0, ',', '.') }}</p>
            </div>
            @include('partials.status', ['status' => $o->status])
        </a>
    @empty
        <div class="card py-10 text-center text-sm text-slate-500">Tidak ada pesanan.</div>
    @endforelse
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
