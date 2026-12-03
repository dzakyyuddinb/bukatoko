@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
@php $back = auth()->user()?->isAdmin() ? route('admin.orders.show', $order) : route('orders.show', $order); @endphp
<div class="mx-auto max-w-sm text-center">
    <x-icon name="qr" class="mx-auto h-12 w-12 text-brand-600" />
    <h1 class="mt-2 text-xl font-bold text-slate-900">Bayar dengan QRIS</h1>
    <p class="text-sm text-slate-500">{{ $order->order_code }}</p>
    <p class="my-4 text-3xl font-bold text-brand-700">Rp{{ number_format($order->total, 0, ',', '.') }}</p>

    <button id="pay-button" class="btn-accent w-full py-3">Tampilkan QRIS</button>
    <a href="{{ $back }}" class="btn-outline mt-3 w-full">Kembali ke pesanan</a>
</div>

@push('scripts')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com' }}/snap/snap.js"
        data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
const back = @json($back);
function pay() {
    snap.pay(@json($snapToken), {
        onSuccess: () => location.href = back,
        onPending: () => location.href = back,
        onError: () => alert('Pembayaran gagal, silakan coba lagi.'),
    });
}
document.getElementById('pay-button').addEventListener('click', pay);
window.addEventListener('load', pay);
</script>
@endpush
@endsection
