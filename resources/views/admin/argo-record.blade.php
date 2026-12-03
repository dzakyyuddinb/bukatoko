<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Rekam Argo GPS - BDR SYSTEM</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
</head>
<body class="h-[100dvh] w-screen overflow-hidden bg-white font-sans text-slate-800 antialiased">
<div class="flex h-full w-full flex-col">

    {{-- Area Peta Fullscreen --}}
    <div class="relative min-h-0 flex-1 w-full">
        <div id="argo-map" class="h-full w-full"></div>

        {{-- Bar Info Mengambang Atas --}}
        <div class="pointer-events-none absolute inset-x-3 top-3 z-[500] space-y-2">
            <div class="pointer-events-auto flex items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white/95 px-3 py-2 shadow-md backdrop-blur">
                <div class="flex min-w-0 items-center gap-2">
                    <a href="{{ route('admin.argo') }}" id="btn-back"
                       class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50"
                       aria-label="Kembali">
                        <x-icon name="arrow-left" class="h-5 w-5" />
                    </a>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900">{{ $price->service->name }} &middot; {{ $customerName }}</p>
                        <p class="truncate text-[11px] text-slate-500" id="gps-accuracy">Mencari sinyal GPS stabil...</p>
                    </div>
                </div>
                <span id="argo-badge" class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-[11px] font-semibold text-green-700">
                    <span id="argo-dot" class="h-2 w-2 animate-pulse rounded-full bg-green-600"></span>
                    <span id="argo-status-text">Merekam</span>
                </span>
            </div>

            @error('route_points')
                <div class="pointer-events-auto rounded-xl border border-red-200 bg-red-50/95 px-3 py-2 text-xs font-medium text-red-700 shadow-sm">{{ $message }}</div>
            @enderror
            <div id="gps-error" class="pointer-events-auto hidden rounded-xl border border-red-200 bg-red-50/95 px-3 py-2 text-xs font-medium text-red-700 shadow-sm"></div>
        </div>

        {{-- Tombol Mengambang Peta (Jeda & Pusatkan) --}}
        <div class="absolute bottom-4 right-3 z-[500] flex flex-col gap-2">
            <button type="button" id="btn-pause" title="Jeda rekaman"
                    class="grid h-11 w-11 place-items-center rounded-2xl border border-slate-200 bg-white/95 text-slate-700 shadow-md backdrop-blur hover:bg-slate-50">
                <x-icon name="pause" class="h-5 w-5" />
            </button>
            <button type="button" id="btn-resume" title="Lanjutkan rekaman"
                    class="hidden grid h-11 w-11 place-items-center rounded-2xl border border-brand-600 bg-brand-600 text-white shadow-md hover:bg-brand-700">
                <x-icon name="play" class="h-5 w-5" />
            </button>
            <button type="button" id="btn-locate" title="Pusatkan lokasi"
                    class="grid h-11 w-11 place-items-center rounded-2xl border border-slate-200 bg-white/95 text-brand-600 shadow-md backdrop-blur hover:bg-brand-50">
                <x-icon name="locate" class="h-5 w-5" />
            </button>
        </div>
    </div>

    {{-- Panel Informasi & Slide Selesai di Bawah --}}
    <div class="shrink-0 border-t border-slate-200 bg-white px-4 pb-5 pt-3 shadow-[0_-6px_24px_rgba(15,23,42,0.08)]">
        <div class="mx-auto max-w-lg">
            <div class="mb-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-slate-50 px-2 py-2.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Jarak</p>
                    <p class="mt-0.5 text-lg font-bold text-slate-900 sm:text-xl"><span id="argo-distance">0,00</span> <span class="text-xs font-medium text-slate-500">km</span></p>
                </div>
                <div class="rounded-xl bg-brand-50 px-2 py-2.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-brand-700">Biaya</p>
                    <p class="mt-0.5 text-lg font-bold text-brand-700 sm:text-xl" id="argo-fare">Rp0</p>
                </div>
                <div class="rounded-xl bg-slate-50 px-2 py-2.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Durasi</p>
                    <p class="mt-0.5 text-lg font-bold text-slate-900 sm:text-xl" id="argo-duration">00:00</p>
                </div>
            </div>

            {{-- Tombol Slide Selesai & QRIS --}}
            <div id="slide-track"
                 class="relative flex h-14 w-full select-none items-center overflow-hidden rounded-2xl border border-accent-200 bg-accent-50 p-1 touch-none">
                <div id="slide-fill" class="pointer-events-none absolute inset-y-0 left-0 w-0 rounded-2xl bg-accent-500/20"></div>
                <div id="slide-label" class="pointer-events-none w-full pl-12 pr-4 text-center text-sm font-semibold text-accent-600">
                    Geser untuk Selesai &amp; QRIS
                </div>
                <div id="slide-thumb"
                     class="absolute left-1 top-1 flex h-12 w-12 cursor-grab items-center justify-center rounded-xl bg-accent-500 text-white shadow-md active:cursor-grabbing">
                    <x-icon name="arrow-right" id="slide-icon-arrow" class="h-5 w-5" />
                    <x-icon name="check" id="slide-icon-check" class="hidden h-5 w-5" />
                </div>
            </div>

            <div class="mt-2.5 flex items-center justify-between text-xs text-slate-500">
                <span id="argo-meta">0 titik &middot; <span id="wakelock-status">Layar aktif</span></span>
                <div class="flex items-center gap-3">
                    <button type="button" id="btn-finish-save" class="font-medium text-brand-600 hover:underline">Simpan tanpa QRIS</button>
                    <button type="button" id="btn-reset" class="font-medium text-red-600 hover:underline">Reset</button>
                </div>
            </div>
        </div>
    </div>
</div>

<form id="argo-form" method="POST" action="{{ route('admin.argo.complete') }}" class="hidden">
    @csrf
    <input type="hidden" name="started_at" id="input-started-at">
    <input type="hidden" name="duration_seconds" id="input-duration" value="0">
    <input type="hidden" name="route_points" id="input-route-points" value="[]">
    <input type="hidden" name="action" id="input-action" value="pay">
</form>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(() => {
    const STORAGE_KEY = 'bdr_argo_v2';
    const IS_FRESH = @json((bool) session('argo_fresh'));
    const RATE = {
        type: @json($price->calc_type),
        price: {{ (float) $price->price }},
        free: {{ (float) ($price->free_km ?? 0) }},
        extra: {{ (float) ($price->extra_price ?? 0) }},
    };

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

    function calculateFare(km) {
        if (RATE.type === 'trip_km') {
            return Math.round(RATE.price + Math.max(0, km - RATE.free) * RATE.extra);
        }
        return Math.round(km * RATE.price);
    }

    // Kalman Filter 2D ringan untuk meredam loncatan & getaran GPS
    let kalman = { lat: null, lng: null, variance: -1, timeMs: 0 };
    const Q_MPS = 3.0;
    function resetKalman() { kalman = { lat: null, lng: null, variance: -1, timeMs: 0 }; }
    function smoothGps(lat, lng, accuracy, timeMs) {
        const acc = Math.max(accuracy || 15, 3);
        if (kalman.variance < 0) {
            kalman = { lat, lng, variance: acc * acc, timeMs };
            return [Number(lat.toFixed(6)), Number(lng.toFixed(6))];
        }
        const dt = Math.max(0, (timeMs - kalman.timeMs) / 1000);
        if (dt > 0) {
            kalman.variance += dt * Q_MPS * Q_MPS;
            kalman.timeMs = timeMs;
        }
        const K = kalman.variance / (kalman.variance + acc * acc);
        kalman.lat += K * (lat - kalman.lat);
        kalman.lng += K * (lng - kalman.lng);
        kalman.variance = (1 - K) * kalman.variance;
        return [Number(kalman.lat.toFixed(6)), Number(kalman.lng.toFixed(6))];
    }

    // State
    let state = {
        status: 'recording', // recording | paused
        startedAt: new Date().toISOString(),
        elapsedSec: 0,
        lastTickAt: Date.now(),
        points: [],
    };
    let watchStartedAt = Date.now();
    let pendingSpike = null;
    let userDraggingMap = false;
    let watchId = null;
    let timerId = null;
    let wakeLock = null;

    // DOM
    const elDist = document.getElementById('argo-distance');
    const elFare = document.getElementById('argo-fare');
    const elDur = document.getElementById('argo-duration');
    const elAcc = document.getElementById('gps-accuracy');
    const elMeta = document.getElementById('argo-meta');
    const elErr = document.getElementById('gps-error');
    const elBadge = document.getElementById('argo-badge');
    const elDot = document.getElementById('argo-dot');
    const elStatusText = document.getElementById('argo-status-text');

    const btnPause = document.getElementById('btn-pause');
    const btnResume = document.getElementById('btn-resume');
    const btnLocate = document.getElementById('btn-locate');
    const btnFinishSave = document.getElementById('btn-finish-save');
    const btnReset = document.getElementById('btn-reset');
    const btnBack = document.getElementById('btn-back');

    const form = document.getElementById('argo-form');
    const inpStartedAt = document.getElementById('input-started-at');
    const inpDuration = document.getElementById('input-duration');
    const inpRoutePoints = document.getElementById('input-route-points');
    const inpAction = document.getElementById('input-action');

    // Init fullscreen Leaflet map
    const map = L.map('argo-map', { zoomControl: false }).setView([-6.2, 106.816666], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    map.on('dragstart', () => { userDraggingMap = true; });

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

    function redrawMap(center = false) {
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
                    radius: 9, color: '#ffffff', weight: 3, fillColor: '#f97316', fillOpacity: 1,
                }).addTo(map);
            } else {
                currentMarker.setLatLng(last);
            }

            if (center && !userDraggingMap) {
                if (latlngs.length === 1) {
                    map.setView(last, 17);
                } else {
                    map.panTo(last, { animate: true, duration: 0.4 });
                }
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
        elDist.textContent = fmtKm(km);
        elFare.textContent = fmtRp(fare);
        elDur.textContent = fmtDur(currentElapsedSec());
        const wlText = wakeLock ? 'Layar dijaga menyala' : 'Biarkan layar terbuka';
        elMeta.textContent = `${state.points.length} titik · ${wlText}`;

        if (state.status === 'recording') {
            elBadge.className = 'inline-flex shrink-0 items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-[11px] font-semibold text-green-700';
            elDot.className = 'h-2 w-2 animate-pulse rounded-full bg-green-600';
            elStatusText.textContent = 'Merekam';
            btnPause.classList.remove('hidden');
            btnResume.classList.add('hidden');
        } else {
            elBadge.className = 'inline-flex shrink-0 items-center gap-1.5 rounded-full bg-accent-100 px-2.5 py-1 text-[11px] font-semibold text-accent-600';
            elDot.className = 'h-2 w-2 rounded-full bg-accent-500';
            elStatusText.textContent = 'Dijeda';
            btnPause.classList.add('hidden');
            btnResume.classList.remove('hidden');
        }
    }

    async function acquireWakeLock() {
        if (!('wakeLock' in navigator)) return;
        try {
            wakeLock = await navigator.wakeLock.request('screen');
            renderUI();
            wakeLock.addEventListener('release', () => { wakeLock = null; renderUI(); });
        } catch {}
    }

    async function releaseWakeLock() {
        try {
            if (wakeLock) { await wakeLock.release(); wakeLock = null; }
        } catch {}
    }

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && state.status === 'recording') acquireWakeLock();
    });

    function onPosition(pos) {
        if (state.status !== 'recording') return;
        showError('');

        const { latitude, longitude, accuracy, speed } = pos.coords;
        const acc = Math.round(accuracy || 0);
        const nowMs = pos.timestamp || Date.now();
        const nowSec = Math.floor(nowMs / 1000);

        // 1. Filter akurasi ketat (hindari titik BTS/WiFi yang lari-lari)
        const waitElapsed = (Date.now() - watchStartedAt) / 1000;
        const maxAcc = state.points.length === 0 ? (waitElapsed > 6 ? 35 : 25) : 25;
        if (!accuracy || accuracy > maxAcc) {
            elAcc.textContent = `Menunggu sinyal GPS stabil (±${acc} m)`;
            return;
        }

        elAcc.textContent = `GPS akurat (±${acc} m)`;

        // 2. Haluskan koordinat dengan Kalman Filter 2D
        const [lat, lng] = smoothGps(latitude, longitude, accuracy, nowMs);

        if (!accuracyCircle) {
            accuracyCircle = L.circle([lat, lng], { radius: acc, color: '#2563eb', weight: 1, fillOpacity: 0.08 }).addTo(map);
        } else {
            accuracyCircle.setLatLng([lat, lng]).setRadius(acc);
        }

        if (state.points.length > 0) {
            const prev = state.points[state.points.length - 1];
            const dist = haversineMeters(prev[0], prev[1], lat, lng);
            const dt = Math.max(1, nowSec - (prev[2] || nowSec));

            // 3. Jika kendaraan diam (kecepatan sensor < 0.8 m/s ~ 2.9 km/jam) dan masih dalam radius 20m, abaikan getaran
            if (speed !== null && !Number.isNaN(speed) && speed < 0.8 && dist < 20) {
                pendingSpike = null;
                return;
            }

            // 4. Ambang gerak dinamis berdasarkan ketidakpastian GPS (minimal 10 m)
            const minMove = Math.max(10, Math.min(20, accuracy * 0.8));
            if (dist < minMove) {
                pendingSpike = null;
                return;
            }

            // 5. Tolak loncatan sinyal mustahil (> 38 m/s ~ 136 km/jam)
            if ((dist / dt) > 38) {
                pendingSpike = null;
                return;
            }

            // 6. Konfirmasi 2 tahap jika ada loncatan mendadak (> 35m dalam <= 3 dtk)
            if (dist > 35 && dt <= 3) {
                if (!pendingSpike || haversineMeters(pendingSpike[0], pendingSpike[1], lat, lng) > 25) {
                    pendingSpike = [lat, lng, nowSec];
                    return;
                }
            }
            pendingSpike = null;
        }

        state.points.push([lat, lng, nowSec]);
        redrawMap(true);
        renderUI();
        saveState();
    }

    function onGeoError(err) {
        const messages = {
            1: 'Izin lokasi ditolak. Aktifkan izin lokasi di browser agar Argo bisa merekam.',
            2: 'Sinyal GPS tidak tersedia. Pastikan Lokasi/GPS di HP menyala.',
            3: 'Mencari sinyal GPS... coba ke area terbuka.',
        };
        showError(messages[err.code] || 'Gagal membaca lokasi GPS.');
    }

    function startWatcher() {
        if (!('geolocation' in navigator)) {
            showError('Browser tidak mendukung GPS.');
            return;
        }
        stopWatcher();
        watchStartedAt = Date.now();
        elAcc.textContent = 'Mencari sinyal GPS stabil...';
        watchId = navigator.geolocation.watchPosition(onPosition, onGeoError, {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 15000,
        });
        timerId = setInterval(() => {
            elDur.textContent = fmtDur(currentElapsedSec());
        }, 1000);
        acquireWakeLock();
    }

    function stopWatcher() {
        if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
        if (timerId !== null) { clearInterval(timerId); timerId = null; }
        releaseWakeLock();
    }

    btnPause.addEventListener('click', () => {
        state.elapsedSec = currentElapsedSec();
        state.lastTickAt = null;
        state.status = 'paused';
        stopWatcher();
        elAcc.textContent = 'Rekaman dijeda';
        renderUI();
        saveState();
    });

    btnResume.addEventListener('click', () => {
        state.status = 'recording';
        state.lastTickAt = Date.now();
        pendingSpike = null;
        startWatcher();
        renderUI();
        saveState();
    });

    btnLocate.addEventListener('click', () => {
        userDraggingMap = false;
        if (state.points.length > 0) {
            const last = state.points[state.points.length - 1];
            map.setView([last[0], last[1]], 17, { animate: true });
        }
    });

    btnReset.addEventListener('click', () => {
        if (!confirm('Reset jarak dan mulai ulang rekaman dari 0?')) return;
        resetKalman();
        pendingSpike = null;
        state = { status: 'recording', startedAt: new Date().toISOString(), elapsedSec: 0, lastTickAt: Date.now(), points: [] };
        userDraggingMap = false;
        redrawMap(false);
        startWatcher();
        renderUI();
        saveState();
    });

    btnBack.addEventListener('click', e => {
        if (state.points.length > 0 && !confirm('Kembali ke halaman pilih kendaraan? Rekaman saat ini tetap tersimpan sementara.')) {
            e.preventDefault();
        }
    });

    function submitArgo(action) {
        if (state.points.length === 0) {
            showError('Belum ada titik GPS terekam. Tunggu sinyal GPS terkunci dulu.');
            return false;
        }
        const km = computeDistanceKm(state.points);
        if (calculateFare(km) < 1) {
            showError('Jarak masih 0,00 km sehingga total biaya Rp0.');
            return false;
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
        return true;
    }

    btnFinishSave.addEventListener('click', () => {
        if (confirm('Selesaikan perjalanan dan simpan pesanan tanpa membuka QRIS?')) {
            submitArgo('save');
        }
    });

    // Slide-to-Finish (mendukung sentuh HP & mouse desktop)
    const track = document.getElementById('slide-track');
    const thumb = document.getElementById('slide-thumb');
    const fill = document.getElementById('slide-fill');
    const label = document.getElementById('slide-label');
    const iconArrow = document.getElementById('slide-icon-arrow');
    const iconCheck = document.getElementById('slide-icon-check');

    let dragging = false;
    let startX = 0;
    let currentX = 0;

    function maxSlide() {
        return Math.max(1, track.clientWidth - thumb.offsetWidth - 8);
    }

    function setSlide(px, animate = false) {
        const max = maxSlide();
        const clamped = Math.max(0, Math.min(max, px));
        currentX = clamped;
        const ratio = clamped / max;

        thumb.style.transition = animate ? 'transform 200ms ease' : 'none';
        fill.style.transition = animate ? 'width 200ms ease' : 'none';
        thumb.style.transform = `translateX(${clamped}px)`;
        fill.style.width = `${clamped + thumb.offsetWidth + 4}px`;
        label.style.opacity = String(Math.max(0.15, 1 - ratio * 1.1));

        const ready = ratio >= 0.85;
        iconArrow.classList.toggle('hidden', ready);
        iconCheck.classList.toggle('hidden', !ready);
    }

    thumb.addEventListener('pointerdown', e => {
        dragging = true;
        startX = e.clientX - currentX;
        thumb.setPointerCapture(e.pointerId);
    });

    thumb.addEventListener('pointermove', e => {
        if (!dragging) return;
        setSlide(e.clientX - startX, false);
    });

    function endSlide() {
        if (!dragging) return;
        dragging = false;
        const ratio = currentX / maxSlide();
        if (ratio >= 0.85) {
            setSlide(maxSlide(), true);
            label.textContent = 'Memproses pesanan...';
            label.style.opacity = '1';
            if (!submitArgo('pay')) {
                label.textContent = 'Geser untuk Selesai & QRIS';
                setSlide(0, true);
            }
        } else {
            setSlide(0, true);
        }
    }
    thumb.addEventListener('pointerup', endSlide);
    thumb.addEventListener('pointercancel', endSlide);

    // Boot: mulai baru atau pulihkan rekaman dari localStorage
    if (IS_FRESH) {
        try { localStorage.removeItem(STORAGE_KEY); } catch {}
        saveState();
        startWatcher();
    } else {
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
            if (saved && Array.isArray(saved.points)) {
                state = saved;
                if (state.points.length > 0) {
                    const last = state.points[state.points.length - 1];
                    kalman = { lat: last[0], lng: last[1], variance: 100, timeMs: (last[2] || Math.floor(Date.now() / 1000)) * 1000 };
                }
                redrawMap(true);
                if (state.status === 'recording') {
                    state.lastTickAt = Date.now();
                    startWatcher();
                } else {
                    elAcc.textContent = 'Rekaman dipulihkan (dijeda)';
                }
            } else {
                startWatcher();
            }
        } catch {
            startWatcher();
        }
    }

    renderUI();
})();
</script>
</body>
</html>
