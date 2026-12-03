@extends('layouts.app')
@section('title', 'Argo GPS')
@section('content')
<div class="mb-4 flex items-center justify-between gap-2">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Argo Antar Jemput</h1>
        <p class="text-sm text-slate-500">Pilih kendaraan, tarif, dan pelanggan sebelum mulai merekam rute.</p>
    </div>
</div>

@if ($activeSetup)
    <a href="{{ route('admin.argo.record') }}"
       class="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 hover:bg-brand-100">
        <span class="flex items-center gap-2 font-semibold">
            <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-green-600"></span>
            Ada perjalanan Argo yang sedang berjalan
        </span>
        <span class="inline-flex items-center gap-1 font-bold">Lanjutkan <x-icon name="arrow-right" class="h-4 w-4" /></span>
    </a>
@endif

<form method="POST" action="{{ route('admin.argo.start') }}" class="space-y-4">
    @csrf

    <div class="card space-y-3">
        <h2 class="font-semibold text-slate-900">1. Kendaraan &amp; Tarif</h2>
        @forelse ($prices as $p)
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="radio" name="service_price_id" value="{{ $p->id }}" class="mt-1 accent-blue-600" required
                       @checked(old('service_price_id', $prices->first()->id) == $p->id)>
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
        <h2 class="font-semibold text-slate-900">2. Pelanggan</h2>
        <div class="grid grid-cols-2 gap-2 text-sm">
            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="radio" name="customer_mode" value="existing" class="accent-blue-600"
                       {{ old('customer_mode', $customers->isNotEmpty() ? 'existing' : 'new') === 'existing' ? 'checked' : '' }}>
                Sudah terdaftar
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="radio" name="customer_mode" value="new" class="accent-blue-600"
                       {{ old('customer_mode', $customers->isNotEmpty() ? 'existing' : 'new') === 'new' ? 'checked' : '' }}>
                Pelanggan baru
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
        <h2 class="font-semibold text-slate-900">3. Keterangan Lokasi &amp; Catatan (opsional)</h2>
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

    <button class="btn-primary w-full py-3.5 text-base" @disabled($prices->isEmpty())>
        <x-icon name="play" class="h-5 w-5" /> Mulai Rekam Argo
    </button>
</form>

@push('scripts')
<script>
const radios = document.querySelectorAll('input[name=customer_mode]');
function toggle() {
    const mode = document.querySelector('input[name=customer_mode]:checked')?.value || 'existing';
    document.querySelectorAll('[data-mode]').forEach(el => el.hidden = el.dataset.mode !== mode);
}
radios.forEach(r => r.addEventListener('change', toggle));
toggle();
</script>
@endpush
@endsection
