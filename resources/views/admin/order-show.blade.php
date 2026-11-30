@extends('layouts.app')
@section('title', 'Detail Pesanan')
@section('content')
<a href="{{ route('admin.orders') }}" class="mb-3 inline-block text-sm text-brand-600">&larr; Semua pesanan</a>

<div class="card mb-3 text-sm">
    <p class="text-xs text-slate-500">Pelanggan</p>
    <p class="font-semibold text-slate-900">{{ $order->user->name }}</p>
    <p class="text-slate-500">{{ $order->user->phone }} {{ $order->user->email }}</p>
    @if ($order->creator)<p class="mt-1 text-xs text-slate-500">Dibuat oleh admin: {{ $order->creator->name }}</p>@endif
</div>

@include('partials.order-detail')

<form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card mt-4 space-y-3">
    @csrf @method('PATCH')
    <label class="label">Ubah status pesanan</label>
    <select name="status" class="input">
        @foreach (\App\Models\Order::STATUS_LABELS as $k => $l)
            <option value="{{ $k }}" @selected($order->status === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <button class="btn-primary w-full">Simpan status</button>
</form>
@endsection
