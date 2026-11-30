@extends('layouts.app')
@section('title', 'Pesanan Saya')
@section('content')
<h1 class="mb-4 text-xl font-bold text-slate-900">Pesanan saya</h1>
<div class="space-y-3">
    @forelse ($orders as $o)
        <a href="{{ route('orders.show', $o) }}" class="card flex items-center justify-between gap-3 hover:border-brand-200">
            <div>
                <p class="font-semibold text-slate-900">{{ $o->order_code }}</p>
                <p class="text-xs text-slate-500">{{ $o->created_at->format('d M Y H:i') }}</p>
                <p class="mt-1 text-sm font-bold text-brand-700">Rp{{ number_format($o->total, 0, ',', '.') }}</p>
            </div>
            @include('partials.status', ['status' => $o->status])
        </a>
    @empty
        <div class="card py-10 text-center text-sm text-slate-500">Belum ada pesanan.</div>
    @endforelse
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
