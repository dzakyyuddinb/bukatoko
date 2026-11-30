<div class="card">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs text-slate-500">Kode pesanan</p>
            <p class="font-bold text-slate-900">{{ $order->order_code }}</p>
            <p class="text-xs text-slate-500">{{ $order->created_at->format('d M Y H:i') }}</p>
        </div>
        @include('partials.status', ['status' => $order->status])
    </div>
</div>

<div class="card mt-3">
    <h2 class="mb-2 font-semibold text-slate-900">Rincian</h2>
    <ul class="divide-y divide-slate-100 text-sm">
        @foreach ($order->items as $i)
            <li class="py-2">
                <div class="flex justify-between gap-3">
                    <span>{{ $i->service_name }}<br><span class="text-slate-500">{{ $i->price_label }} &middot; {{ (int) $i->qty }} {{ $i->unit }}</span></span>
                    <span class="font-medium">Rp{{ number_format($i->subtotal, 0, ',', '.') }}</span>
                </div>
                @if (! empty($i->options['pickup_address']))
                    <div class="mt-2 space-y-1 rounded-xl bg-brand-50 p-3 text-xs text-slate-600">
                        <p><span class="font-semibold">Jemput:</span> {{ $i->options['pickup_address'] }}</p>
                        <p><span class="font-semibold">Tujuan:</span> {{ $i->options['destination_address'] }}</p>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-2 flex justify-between border-t border-slate-200 pt-3">
        <span class="font-semibold">Total</span>
        <span class="text-lg font-bold text-brand-700">Rp{{ number_format($order->total, 0, ',', '.') }}</span>
    </div>
</div>

@if ($order->pickup_address || $order->destination_address)
    <div class="card mt-3 space-y-2 text-sm">
        <div><p class="text-xs text-slate-500">Jemput</p><p>{{ $order->pickup_address }}</p></div>
        <div><p class="text-xs text-slate-500">Tujuan</p><p>{{ $order->destination_address }}</p></div>
    </div>
@endif

@if ($order->notes)
    <div class="card mt-3 text-sm"><p class="text-xs text-slate-500">Catatan</p><p>{{ $order->notes }}</p></div>
@endif

<div class="mt-4 grid gap-3 {{ $order->isPayable() ? 'grid-cols-2' : '' }}">
    @if ($order->isPayable())
        <a href="{{ route('orders.pay', $order) }}" class="btn-accent"><x-icon name="qr" class="h-4 w-4" /> Bayar QRIS</a>
    @endif
    @if ($order->payment)
        <form method="POST" action="{{ route('orders.check', $order) }}">
            @csrf
            <button class="btn-outline w-full">Cek status pembayaran</button>
        </form>
    @endif
</div>
