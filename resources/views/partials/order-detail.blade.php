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
                    <span>{{ $i->service_name }}<br><span class="text-slate-500">{{ $i->price_label }} &middot; {{ $i->formattedQty() }} {{ $i->unit }}</span></span>
                    <span class="font-medium">Rp{{ number_format($i->subtotal, 0, ',', '.') }}</span>
                </div>
                @if (! empty($i->options['pickup_address']) || ! empty($i->options['destination_address']))
                    <div class="mt-2 space-y-1 rounded-xl bg-brand-50 p-3 text-xs text-slate-600">
                        @if (! empty($i->options['pickup_address']))
                            <p><span class="font-semibold">Jemput:</span> {{ $i->options['pickup_address'] }}</p>
                        @endif
                        @if (! empty($i->options['destination_address']))
                            <p><span class="font-semibold">Tujuan:</span> {{ $i->options['destination_address'] }}</p>
                        @endif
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

@if ($order->rideTrack && ! empty($order->rideTrack->route_points))
    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @endpush

    <div class="card mt-3 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="flex items-center gap-1.5 font-semibold text-slate-900">
                <x-icon name="map-pin" class="h-4 w-4 text-accent-500" /> Rekaman Rute Argo
            </h2>
            <span class="text-xs font-medium text-brand-700">
                {{ rtrim(rtrim(number_format($order->rideTrack->distance_km, 2, ',', '.'), '0'), ',') }} km &middot; {{ $order->rideTrack->formattedDuration() }}
            </span>
        </div>

        <div class="relative z-0 isolate overflow-hidden rounded-xl border border-slate-200">
            <div id="order-track-map" class="h-64 w-full"></div>
        </div>

        <div class="flex flex-wrap justify-between gap-2 text-xs text-slate-500">
            <span>Mulai: {{ $order->rideTrack->started_at?->format('d M Y H:i') ?? '-' }}</span>
            <span>Selesai: {{ $order->rideTrack->ended_at?->format('d M Y H:i') ?? '-' }}</span>
        </div>
    </div>

    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script>
        (() => {
            const pts = @json($order->rideTrack->route_points);
            if (!Array.isArray(pts) || pts.length === 0) return;
            const latlngs = pts.map(p => [p[0], p[1]]);
            const map = L.map('order-track-map', { scrollWheelZoom: false });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(map);

            const line = L.polyline(latlngs, { color: '#2563eb', weight: 5, opacity: 0.9 }).addTo(map);
            L.circleMarker(latlngs[0], { radius: 7, color: '#fff', weight: 2, fillColor: '#16a34a', fillOpacity: 1 })
                .bindPopup('Titik mulai').addTo(map);
            L.circleMarker(latlngs[latlngs.length - 1], { radius: 7, color: '#fff', weight: 2, fillColor: '#f97316', fillOpacity: 1 })
                .bindPopup('Titik tujuan').addTo(map);

            if (latlngs.length > 1) {
                map.fitBounds(line.getBounds(), { padding: [24, 24] });
            } else {
                map.setView(latlngs[0], 16);
            }
        })();
        </script>
    @endpush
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
