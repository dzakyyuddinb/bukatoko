@extends('layouts.app')
@section('title', 'Bayar QRIS Nominal Bebas')
@section('content')
<div class="mx-auto max-w-md">
    <div class="mb-4">
        <h1 class="text-xl font-bold text-slate-900">QRIS Nominal Bebas</h1>
        <p class="text-sm text-slate-500">Masukkan nominal rupiah untuk langsung membuat QRIS pembayaran.</p>
    </div>

    <form method="POST" action="{{ route('admin.qris.store') }}" class="space-y-4">
        @csrf

        <div class="card border-brand-200 bg-gradient-to-br from-brand-50 to-white space-y-3">
            <div class="text-center">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Tagihan</p>
                <p id="qris-preview" class="mt-1 text-3xl font-bold text-brand-700">Rp0</p>
            </div>

            <div>
                <label class="label" for="amount">Nominal (Rp)</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-base font-semibold text-slate-400">Rp</span>
                    <input class="input pl-11 text-xl font-bold" id="amount" type="number" name="amount"
                           value="{{ old('amount') }}" min="1" max="100000000" step="1"
                           inputmode="numeric" pattern="[0-9]*" placeholder="0" required autofocus data-int>
                </div>
                @error('amount')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ([2000, 5000, 10000, 20000, 50000, 100000] as $preset)
                    <button type="button" data-preset="{{ $preset }}"
                            class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:border-brand-500 hover:bg-brand-50 hover:text-brand-700">
                        Rp{{ number_format($preset, 0, ',', '.') }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="card space-y-3">
            <h2 class="text-sm font-semibold text-slate-900">Informasi Tambahan (opsional)</h2>
            <div>
                <label class="label" for="notes">Catatan / Keterangan</label>
                <input class="input" id="notes" name="notes" placeholder="mis. Print + jilid / titip beli" value="{{ old('notes') }}">
                @error('notes')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="customer_name">Nama pelanggan</label>
                    <input class="input" id="customer_name" name="customer_name" placeholder="Opsional" value="{{ old('customer_name') }}">
                    @error('customer_name')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="customer_phone">No. HP / WhatsApp</label>
                    <input class="input" id="customer_phone" type="tel" name="customer_phone" placeholder="Opsional" value="{{ old('customer_phone') }}">
                    @error('customer_phone')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <button class="btn-accent w-full py-3.5 text-base">
            <x-icon name="qr" class="h-5 w-5" /> Tampilkan QRIS
        </button>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const input = document.getElementById('amount');
    const preview = document.getElementById('qris-preview');
    const update = () => {
        const val = parseInt(input.value, 10) || 0;
        preview.textContent = 'Rp' + val.toLocaleString('id-ID');
    };
    input.addEventListener('input', update);
    document.querySelectorAll('[data-preset]').forEach(btn => {
        btn.addEventListener('click', () => {
            input.value = btn.dataset.preset;
            update();
            input.focus();
        });
    });
    update();
})();
</script>
@endpush
@endsection
