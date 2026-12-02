@extends('layouts.app')
@section('title', 'Argo GPS')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
<div class="mb-4 flex items-center justify-between gap-2">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Argo Antar Jemput</h1>
        <p class="text-sm text-slate-500">Rekam rute &amp; kilometer real-time lewat GPS.</p>
    </div>
    <span id="argo-badge" class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
        <span id="argo-dot" class="h-2 w-2 rounded-full bg-slate-400"></span>
        <span id="argo-status-text">Siap</span>
    </span>
</div>

@error('route_points')
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
@enderror

<div id="gps-error" class="mb-4 hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div>

{{-- Panel Argo Live --}}
<div class="card mb-4 border-brand-200 bg-gradient-to-br from-brand-50 to-white">
    <div class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-xl bg-white p-3 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Jarak</p>
            <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl" id="argo-distance">0,00</p>
            <p class="text-[11px] text-slate-500">km</p>
        </div>
        <div class="rounded-xl bg-white p-3 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Biaya</p>
            <p class="mt-1 text-xl font-bold text-brand-700 sm:text-2xl" id="argo-fare">Rp0</p>
            <p class="text-[11px] text-slate-500" id="argo-rate-hint">-</p>
        </div>
        <div class="rounded-xl bg-white p-3 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Durasi</p>
            <p class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl" id="argo-duration">00:00</p>
            <p class="text-[11px] text-slate-500" id="argo-points">0 titik</p>
        </div>
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
        <span id="gps-accuracy">GPS belum aktif</span>
        <span id="wakelock-status" class="hidden text-brand-700 font-medium">Layar dijaga menyala</span>
    </div>

    {{-- Kontrol Argo --}}
    <div class="mt-4 space-y-2">
        <button type="button" id="btn-start" class="btn-primary w-full py-3">
            <x-icon name="play" class="h-5 w-5" /> Mulai Argo
        </button>

        <div id="active-controls" class="hidden space-y-2">
            <div class="grid grid-cols-2 gap-2">
                <button type="button" id="btn-pause" class="btn-outline py-3">
                    <x-icon name="pause" class="h-5 w-5" /> Jeda
                </button>
                <button type="button" id="btn-resume" class="btn-primary hidden py-3">
                    <x-icon name="play" class="h-5 w-5" /> Lanjutkan
                </button>
                <button type="button" id="btn-finish-pay" class="btn-accent py-3">
                    <x-icon name="qr" class="h-5 w-5" /> Selesai &amp; QRIS
                </button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" id="btn-finish-save" class="btn-outline btn-sm py-2">Simpan pesanan saja</button>
                <button type="button" id="btn-reset" class="btn-danger btn-sm py-2">
                    <x-icon name="refresh" class="h-4 w-4" /> Reset argo
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Peta Rute Live --}}
<div class="card mb-4 overflow-hidden p-0">
    <div class="relative z-0 isolate">
        <div id="argo-map" class="h-72 w-full sm:h-80 md:h-96"></div>
        <button type="button" id="btn-locate" title="Pusatkan peta ke lokasi saya"
                class="absolute right-3 top-3 z-[400] grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-white text-brand-600 shadow-sm hover:bg-brand-50">
            <x-icon name="locate" class="h-5 w-5" />
        </button>
    </div>
    <div class="border-t border-slate-100 bg-slate-50 px-4 py-2 text-xs text-slate-500">
        Biarkan layar terbuka selama berkendara agar GPS terus merekam rute dengan akurat.
    </div>
</div>

{{-- Form Perjalanan & Pelanggan --}}
<form id="argo-form" method="POST" action="{{ route('admin.argo.complete') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="started_at" id="input-started-at" value="{{ old('started_at') }}">
    <input type="hidden" name="duration_seconds" id="input-duration" value="{{ old('duration_seconds', 0) }}">
    <input type="hidden" name="route_points" id="input-route-points" value="{{ old('route_points', '[]') }}">
    <input type="hidden" name="action" id="input-action" value="pay">

    <div class="card space-y-3">
        <h2 class="font-semibold text-slate-900">Kendaraan &amp; Tarif</h2>
        @forelse ($prices as $p)
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="radio" name="service_price_id" value="{{ $p->id }}" class="mt-1 accent-blue-600" required
                       @checked(old('service_price_id', $prices->first()->id) == $p->id)
                       data-type="{{ $p->calc_type }}"
                       data-price="{{ $p->price }}"
                       data-free="{{ $p->free_km ?? 0 }}"
                       data-extra="{{ $p->extra_price ?? 0 }}"
                       data-label="{{ $p->service->name }} - {{ $p->label }}">
                <span class="text-sm">
                    <span class="block font-medium text-slate-800">{{ $p->service->name }} &middot; {{ $p->label }}</span>
                    <span class="text-slate-500">{{ $p->describe() }}</span>
                </span>
            </label>
        @empty
            <p class="text-sm text-red-600">Belum ada layanan antar jemput yang aktif.</p>
        @endforelse
        @error('service_price_id')<p class="err">{{ $message }}</p>@enderror
    </div>

    <div class="card space-y-3">
        <h2 class="font-semibold text-slate-900">Pelanggan</h2>
        <div class="grid grid-cols-2 gap-2 text-sm">
            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="radio" name="customer_mode" value="existing" class="accent-blue-600" {{ old('customer_mode', $customers->isNotEmpty() ? 'existing' : 'new') === 'existing' ? 'checked' : '' }}> Sudah terdaftar
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="radio" name="customer_mode" value="new" class="accent-blue-600" {{ old('customer_mode', $customers->isNotEmpty() ? 'existing' : 'new') === 'new' ? 'checked' : '' }}> Pelanggan baru
            </label>
        </div>
        <div data-mode="existing">
            <select name="customer_id" class="input">
                <option value="">Pilih customer</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }} {{ $c->phone ? '- '.$c->phone : '' }}</option>
                @endforeach
            </select>
            @error('customer_id')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div data-mode="new" class="space-y-3">
            <div>
                <input class="input" name="new_name" placeholder="Nama pelanggan" value="{{ old('new_name') }}">
                @error('new_name')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <input class="input" name="new_phone" placeholder="No. HP / WhatsApp" value="{{ old('new_phone') }}">
                @error('new_phone')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="card space-y-3">
        <h2 class="font-semibold text-slate-900">Keterangan Lokasi &amp; Catatan (opsional)</h2>
        <div>
            <label class="label">Lokasi jemput</label>
            <input class="input" name="pickup_address" placeholder="mis. Depan kampus / Rumah" value="{{ old('pickup_address') }}">
        </div>
        <div>
            <label class="label">Lokasi tujuan</label>
            <input class="input" name="destination_address" placeholder="mis. Stasiun / Pasar" value="{{ old('destination_address') }}">
        </div>
        <div>
            <label class="label">Catatan</label>
            <textarea class="input" name="notes" rows="2" placeholder="Catatan tambahan (opsional)">{{ old('notes') }}</textarea>
        </div>
    </div>
</form>

{{-- Riwayat Rekaman Argo Terbaru --}}
@if ($recentTracks->isNotEmpty())
    <section class="mt-8">
        <h2 class="mb-3 font-semibold text-slate-900">Riwayat Argo terbaru</h2>
        <div class="space-y-3">
            @foreach ($recentTracks as $t)
                @continue(! $t->order)
                <a href="{{ route('admin.orders.show', $t->order) }}" class="card flex items-center justify-between gap-3 hover:border-brand-200">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $t->order->order_code }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $t->order->user->name }} &middot;
                            {{ rtrim(rtrim(number_format($t->distance_km, 2, ',', '.'), '0'), ',') }} km &middot;
                            {{ $t->formattedDuration() }}
                        </p>
                        <p class="mt-1 text-sm font-bold text-brand-700">Rp{{ number_format($t->order->total, 0, ',', '.') }}</p>
                    </div>
                    @include('partials.status', ['status' => $t->order->status])
                </a>
            @endforeach
        </div>
    </section>
@endif

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(() => {
    const STORAGE_KEY = 'bdr_argo_v1';
    const fmtRp = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const fmtKm = km => km.toFixed(2).replace('.', ',');
    const fmtDur = sec => {
        const s = Math.max(0, Math.floor(sec));
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const r = s % 60;
        const pad = n => String(n).padStart(2, '0');
        return h > 0 ? `${h}:${pad(m)}:${pad(r)}` : `${pad(m)}:${pad(r)}`;
    };

    function haversineMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const rad = d => d * Math.PI / 180;
        const dLat = rad(lat2 - lat1);
        const dLng = rad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(a)));
    }

    function computeDistanceKm(pts) {
        let m = 0;
        for (let i = 1; i < pts.length; i++) {
            m += haversineMeters(pts[i - 1][0], pts[i - 1][1], pts[i][0], pts[i][1]);
        }
        return m / 1000;
    }

    // State
    let state = {
        status: 'idle', // idle | recording | paused
        startedAt: null,
        elapsedSec: 0,
        lastTickAt: null,
        points: [], // [[lat, lng, epochSec], ...]
    };

    let watchId = null;
    let timerId = null;
    let wakeLock = null;

    // DOM refs
    const elDist = document.getElementById('argo-distance');
    const elFare = document.getElementById('argo-fare');
    const elRateHint = document.getElementById('argo-rate-hint');
    const elDur = document.getElementById('argo-duration');
    const elPts = document.getElementById('argo-points');
    const elAcc = document.getElementById('gps-accuracy');
    const elWake = document.getElementById('wakelock-status');
    const elErr = document.getElementById('gps-error');
    const elBadge = document.getElementById('argo-badge');
    const elDot = document.getElementById('argo-dot');
    const elStatusText = document.getElementById('argo-status-text');

    const btnStart = document.getElementById('btn-start');
    const activeControls = document.getElementById('active-controls');
    const btnPause = document.getElementById('btn-pause');
    const btnResume = document.getElementById('btn-resume');
    const btnFinishPay = document.getElementById('btn-finish-pay');
    const btnFinishSave = document.getElementById('btn-finish-save');
    const btnReset = document.getElementById('btn-reset');
    const btnLocate = document.getElementById('btn-locate');

    const form = document.getElementById('argo-form');
    const inpStartedAt = document.getElementById('input-started-at');
    const inpDuration = document.getElementById('input-duration');
    const inpRoutePoints = document.getElementById('input-route-points');
    const inpAction = document.getElementById('input-action');

    // Init Leaflet map (default Indonesia)
    const map = L.map('argo-map', { zoomControl: true }).setView([-6.2, 106.816666], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    const polyline = L.polyline([], { color: '#2563eb', weight: 5, opacity: 0.9 }).addTo(map);
    let startMarker = null;
    let currentMarker = null;
    let accuracyCircle = null;

    function showError(msg) {
        if (!msg) {
            elErr.classList.add('hidden');
            elErr.textContent = '';
        } else {
            elErr.classList.remove('hidden');
            elErr.textContent = msg;
        }
    }

    function selectedRate() {
        const r = form.querySelector('input[name=service_price_id]:checked');
        if (!r) return null;
        return {
            type: r.dataset.type,
            price: parseFloat(r.dataset.price) || 0,
            free: parseFloat(r.dataset.free) || 0,
            extra: parseFloat(r.dataset.extra) || 0,
            label: r.dataset.label || '',
        };
    }

    function calculateFare(km) {
        const rate = selectedRate();
        if (!rate) return 0;
        if (rate.type === 'trip_km') {
            return Math.round(rate.price + Math.max(0, km - rate.free) * rate.extra);
        }
        return Math.round(km * rate.price);
    }

    function currentElapsedSec() {
        if (state.status === 'recording' && state.lastTickAt) {
            return state.elapsedSec + Math.floor((Date.now() - state.lastTickAt) / 1000);
        }
        return state.elapsedSec;
    }

    function saveState() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                ...state,
                elapsedSec: currentElapsedSec(),
                lastTickAt: state.status === 'recording' ? Date.now() : null,
            }));
        } catch {}
    }

    function redrawMap(centerOnLast = false) {
        const latlngs = state.points.map(p => [p[0], p[1]]);
        polyline.setLatLngs(latlngs);

        if (latlngs.length > 0) {
            const first = latlngs[0];
            const last = latlngs[latlngs.length - 1];

            if (!startMarker) {
                startMarker = L.circleMarker(first, {
                    radius: 7, color: '#ffffff', weight: 2, fillColor: '#16a34a', fillOpacity: 1,
                }).bindTooltip('Mulai').addTo(map);
            } else {
                startMarker.setLatLng(first);
            }

            if (!currentMarker) {
                currentMarker = L.circleMarker(last, {
                    radius: 8, color: '#ffffff', weight: 3, fillColor: '#f97316', fillOpacity: 1,
                }).bindTooltip('Posisi saat ini').addTo(map);
            } else {
                currentMarker.setLatLng(last);
            }

            if (centerOnLast) {
                map.setView(last, Math.max(map.getZoom(), 16));
            }
        } else {
            if (startMarker) { map.removeLayer(startMarker); startMarker = null; }
            if (currentMarker) { map.removeLayer(currentMarker); currentMarker = null; }
            if (accuracyCircle) { map.removeLayer(accuracyCircle); accuracyCircle = null; }
        }
    }

    function renderUI() {
        const km = computeDistanceKm(state.points);
        const fare = calculateFare(km);
        const rate = selectedRate();

        elDist.textContent = fmtKm(km);
        elFare.textContent = fmtRp(fare);
        elRateHint.textContent = rate ? (rate.type === 'trip_km' ? 'Tarif trip + km' : fmtRp(rate.price) + '/km') : '-';
        elDur.textContent = fmtDur(currentElapsedSec());
        elPts.textContent = state.points.length + ' titik';

        if (state.status === 'idle') {
            elBadge.className = 'inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600';
            elDot.className = 'h-2 w-2 rounded-full bg-slate-400';
            elStatusText.textContent = 'Siap';
            btnStart.classList.remove('hidden');
            activeControls.classList.add('hidden');
        } else if (state.status === 'recording') {
            elBadge.className = 'inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700';
            elDot.className = 'h-2 w-2 animate-pulse rounded-full bg-green-600';
            elStatusText.textContent = 'Merekam GPS';
            btnStart.classList.add('hidden');
            activeControls.classList.remove('hidden');
            btnPause.classList.remove('hidden');
            btnResume.classList.add('hidden');
        } else {
            elBadge.className = 'inline-flex items-center gap-1.5 rounded-full bg-accent-100 px-3 py-1 text-xs font-semibold text-accent-600';
            elDot.className = 'h-2 w-2 rounded-full bg-accent-500';
            elStatusText.textContent = 'Dijeda';
            btnStart.classList.add('hidden');
            activeControls.classList.remove('hidden');
            btnPause.classList.add('hidden');
            btnResume.classList.remove('hidden');
        }
    }

    async function acquireWakeLock() {
        if (!('wakeLock' in navigator)) return;
        try {
            wakeLock = await navigator.wakeLock.request('screen');
            elWake.classList.remove('hidden');
            wakeLock.addEventListener('release', () => elWake.classList.add('hidden'));
        } catch {}
    }

    async function releaseWakeLock() {
        try {
            if (wakeLock) { await wakeLock.release(); wakeLock = null; }
        } catch {}
        elWake.classList.add('hidden');
    }

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && state.status === 'recording') {
            acquireWakeLock();
        }
    });

    function onPosition(pos) {
        showError('');
        const { latitude, longitude, accuracy } = pos.coords;
        const acc = Math.round(accuracy || 0);
        elAcc.textContent = `GPS aktif (akurasi ±${acc} m)`;

        const lat = Number(latitude.toFixed(6));
        const lng = Number(longitude.toFixed(6));
        const nowSec = Math.floor(Date.now() / 1000);

        if (!accuracyCircle) {
            accuracyCircle = L.circle([lat, lng], { radius: acc, color: '#2563eb', weight: 1, fillOpacity: 0.08 }).addTo(map);
        } else {
            accuracyCircle.setLatLng([lat, lng]).setRadius(acc);
        }

        if (state.status !== 'recording') return;

        // Filter akurasi GPS buruk
        const maxAcc = state.points.length === 0 ? 65 : 35;
        if (accuracy && accuracy > maxAcc) {
            elAcc.textContent = `Menunggu sinyal lebih akurat (±${acc} m)`;
            return;
        }

        if (state.points.length > 0) {
            const prev = state.points[state.points.length - 1];
            const dist = haversineMeters(prev[0], prev[1], lat, lng);
            const dt = Math.max(1, nowSec - (prev[2] || nowSec));

            // Abaikan getaran diam (< 5 meter) atau loncatan sinyal mustahil (> 180 km/jam)
            if (dist < 5 || (dist / dt) > 50) {
                return;
            }
        }

        state.points.push([lat, lng, nowSec]);
        redrawMap(true);
        renderUI();
        saveState();
    }

    function onGeoError(err) {
        const messages = {
            1: 'Izin lokasi ditolak. Aktifkan izin lokasi di browser agar Argo bisa merekam kilometer.',
            2: 'Sinyal GPS tidak tersedia. Pastikan GPS/Lokasi di HP aktif.',
            3: 'Waktu pencarian GPS habis. Coba bergerak ke area terbuka.',
        };
        showError(messages[err.code] || 'Gagal membaca lokasi GPS.');
    }

    function startWatcher() {
        if (!('geolocation' in navigator)) {
            showError('Browser ini tidak mendukung GPS (Geolocation).');
            return false;
        }
        stopWatcher();
        elAcc.textContent = 'Mencari sinyal GPS...';
        watchId = navigator.geolocation.watchPosition(onPosition, onGeoError, {
            enableHighAccuracy: true,
            maximumAge: 3000,
            timeout: 15000,
        });
        timerId = setInterval(() => {
            elDur.textContent = fmtDur(currentElapsedSec());
        }, 1000);
        acquireWakeLock();
        return true;
    }

    function stopWatcher() {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        if (timerId !== null) {
            clearInterval(timerId);
            timerId = null;
        }
        releaseWakeLock();
    }

    btnStart.addEventListener('click', () => {
        state.status = 'recording';
        state.startedAt = new Date().toISOString();
        state.elapsedSec = 0;
        state.lastTickAt = Date.now();
        state.points = [];
        if (startWatcher()) {
            redrawMap(false);
            renderUI();
            saveState();
        } else {
            state.status = 'idle';
        }
    });

    btnPause.addEventListener('click', () => {
        state.elapsedSec = currentElapsedSec();
        state.lastTickAt = null;
        state.status = 'paused';
        stopWatcher();
        elAcc.textContent = 'GPS dijeda';
        renderUI();
        saveState();
    });

    btnResume.addEventListener('click', () => {
        state.status = 'recording';
        state.lastTickAt = Date.now();
        if (startWatcher()) {
            renderUI();
            saveState();
        }
    });

    btnReset.addEventListener('click', () => {
        if (!confirm('Batalkan dan hapus rekaman argo saat ini?')) return;
        stopWatcher();
        state = { status: 'idle', startedAt: null, elapsedSec: 0, lastTickAt: null, points: [] };
        try { localStorage.removeItem(STORAGE_KEY); } catch {}
        elAcc.textContent = 'GPS belum aktif';
        showError('');
        redrawMap(false);
        renderUI();
    });

    btnLocate.addEventListener('click', () => {
        if (state.points.length > 0) {
            const last = state.points[state.points.length - 1];
            map.setView([last[0], last[1]], 16);
            return;
        }
        if (!('geolocation' in navigator)) return;
        navigator.geolocation.getCurrentPosition(pos => {
            map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        }, onGeoError, { enableHighAccuracy: true, timeout: 10000 });
    });

    function submitArgo(action) {
        if (state.points.length === 0) {
            showError('Belum ada titik GPS yang terekam. Tunggu hingga sinyal GPS terkunci.');
            return;
        }
        const km = computeDistanceKm(state.points);
        const fare = calculateFare(km);
        if (fare < 1) {
            showError('Jarak masih 0,00 km sehingga biaya masih Rp0.');
            return;
        }

        // Validasi input pelanggan di sisi klien supaya driver langsung tahu sebelum submit
        const mode = form.querySelector('input[name=customer_mode]:checked')?.value;
        if (mode === 'existing' && !form.querySelector('select[name=customer_id]').value) {
            showError('Pilih customer terlebih dahulu, atau pilih tab Pelanggan baru.');
            form.querySelector('select[name=customer_id]').focus();
            return;
        }
        if (mode === 'new') {
            const nm = form.querySelector('input[name=new_name]').value.trim();
            const ph = form.querySelector('input[name=new_phone]').value.trim();
            if (!nm || !ph) {
                showError('Isi nama dan nomor HP pelanggan baru terlebih dahulu.');
                return;
            }
        }

        const finalDur = currentElapsedSec();
        state.elapsedSec = finalDur;
        state.lastTickAt = null;
        state.status = 'paused';
        stopWatcher();
        saveState();

        inpStartedAt.value = state.startedAt || new Date().toISOString();
        inpDuration.value = String(finalDur);
        inpRoutePoints.value = JSON.stringify(state.points);
        inpAction.value = action;
        form.submit();
    }

    btnFinishPay.addEventListener('click', () => submitArgo('pay'));
    btnFinishSave.addEventListener('click', () => submitArgo('save'));

    // Toggle pelanggan lama / baru
    const modeRadios = form.querySelectorAll('input[name=customer_mode]');
    function toggleCustomerMode() {
        const mode = form.querySelector('input[name=customer_mode]:checked')?.value || 'existing';
        form.querySelectorAll('[data-mode]').forEach(el => el.hidden = el.dataset.mode !== mode);
    }
    modeRadios.forEach(r => r.addEventListener('change', toggleCustomerMode));
    toggleCustomerMode();

    // Update estimasi biaya langsung jika tarif diubah
    form.querySelectorAll('input[name=service_price_id]').forEach(r => r.addEventListener('change', renderUI));

    // Pulihkan state dari localStorage jika browser sempat ter-refresh
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        if (saved && saved.status && saved.status !== 'idle' && Array.isArray(saved.points)) {
            state = saved;
            redrawMap(true);
            if (state.status === 'recording') {
                state.lastTickAt = Date.now();
                startWatcher();
            } else {
                elAcc.textContent = 'Rekaman dipulihkan (dijeda)';
            }
        } else if ('geolocation' in navigator) {
            navigator.geolocation.getCurrentPosition(pos => {
                if (state.points.length === 0) {
                    map.setView([pos.coords.latitude, pos.coords.longitude], 15);
                }
            }, () => {}, { enableHighAccuracy: false, timeout: 6000 });
        }
    } catch {}

    renderUI();
})();
</script>
@endpush
@endsection
