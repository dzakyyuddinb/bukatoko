@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
    @php $isAdmin = auth()->user()?->isAdmin() ?? false; @endphp
    <h1 class="mb-4 text-xl font-bold text-slate-900">Checkout</h1>

    <form method="POST" action="{{ route('checkout.store') }}" class="space-y-4">
        @csrf

        @if ($isAdmin)
            <div class="card space-y-3" x-data>
                <h2 class="font-semibold text-slate-900">Pelanggan</h2>
                <div class="grid grid-cols-2 gap-2 text-sm">
                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="customer_mode" value="existing" class="accent-blue-600" {{ old('customer_mode', 'existing') === 'existing' ? 'checked' : '' }}> Sudah terdaftar
                    </label>
                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="customer_mode" value="new" class="accent-blue-600" {{ old('customer_mode') === 'new' ? 'checked' : '' }}> Pelanggan baru
                    </label>
                </div>
                <div data-mode="existing">
                    <select name="customer_id" class="input">
                        <option value="">Pilih customer</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }}
                                {{ $c->phone ? '- ' . $c->phone : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id')
                    <p class="err">{{ $message }}</p>@enderror
                </div>
                <div data-mode="new" class="space-y-3">
                    <div>
                        <input class="input" name="new_name" placeholder="Nama pelanggan" value="{{ old('new_name') }}">
                        @error('new_name')
                        <p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <input class="input" name="new_phone" placeholder="No. HP" value="{{ old('new_phone') }}">
                        @error('new_phone')
                        <p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        @elseif (!auth()->check())
            <div class="card space-y-3">
                <h2 class="font-semibold text-slate-900">Data Pemesan</h2>
                <div>
                    <label class="label" for="customer_name">Nama lengkap</label>
                    <input class="input" id="customer_name" name="customer_name" placeholder="Masukkan nama kamu"
                        value="{{ old('customer_name', $guestProfile['name'] ?? '') }}" required>
                    @error('customer_name')
                    <p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="customer_phone">No. HP / WhatsApp</label>
                    <input class="input" id="customer_phone" type="tel" name="customer_phone" placeholder="mis. 081234567890"
                        value="{{ old('customer_phone', $guestProfile['phone'] ?? '') }}" required>
                    @error('customer_phone')
                    <p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
        @endif

        <div class="card">
            <label class="label">Catatan (opsional)</label>
            <textarea class="input" name="notes" rows="2">{{ old('notes') }}</textarea>
        </div>

        <div class="card">
            <h2 class="mb-2 font-semibold text-slate-900">Ringkasan</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @php
                    /** @var list<array{price: \App\Models\ServicePrice, qty: float|int, subtotal: int}> $lines */
                @endphp
                @foreach ($lines as $l)
                    @php
                        /** @var \App\Models\ServicePrice $price */
                        $price = $l['price'];
                        $pid = $price->id;
                    @endphp
                    <li class="py-3">
                        <div class="flex justify-between gap-3">
                            <span>{{ $price->service->name }}<br><span class="text-slate-500">{{ $price->label }}
                                    &middot; {{ (int) $l['qty'] }} {{ $price->unit }}</span></span>
                            <span class="font-medium">Rp{{ number_format($l['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        @if ($price->service->requires_address)
                            <div class="mt-3 space-y-3 rounded-xl bg-brand-50 p-3">
                                <div>
                                    <label class="label">Alamat jemput</label>
                                    <textarea class="input" name="addresses[{{ $pid }}][pickup]" rows="2"
                                        required>{{ old("addresses.$pid.pickup") }}</textarea>
                                    @error("addresses.$pid.pickup")
                                    <p class="err">Alamat jemput wajib diisi.</p>@enderror
                                </div>
                                <div>
                                    <label class="label">Alamat tujuan</label>
                                    <textarea class="input" name="addresses[{{ $pid }}][destination]" rows="2"
                                        required>{{ old("addresses.$pid.destination") }}</textarea>
                                    @error("addresses.$pid.destination")
                                    <p class="err">Alamat tujuan wajib diisi.</p>@enderror
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-2 flex justify-between border-t border-slate-200 pt-3">
                <span class="font-semibold">Total</span>
                <span class="text-lg font-bold text-brand-700">Rp{{ number_format($total, 0, ',', '.') }}</span>
            </div>
            <p class="mt-2 flex items-center gap-1.5 text-xs text-slate-500"><x-icon name="qr" class="h-4 w-4" /> Pembayaran
                via QRIS.</p>
        </div>

        <button class="btn-accent w-full py-3">Buat pesanan</button>
    </form>

    @if ($isAdmin)
        @push('scripts')
            <script>
                const radios = document.querySelectorAll('input[name=customer_mode]');
                function toggle() {
                    const mode = document.querySelector('input[name=customer_mode]:checked').value;
                    document.querySelectorAll('[data-mode]').forEach(el => el.hidden = el.dataset.mode !== mode);
                }
                radios.forEach(r => r.addEventListener('change', toggle));
                toggle();
            </script>
        @endpush
    @endif
@endsection