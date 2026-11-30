@extends('layouts.app')
@section('title', $service->exists ? 'Edit Layanan' : 'Layanan Baru')
@section('content')
<a href="{{ route('admin.services') }}" class="mb-3 inline-block text-sm text-brand-600">&larr; Semua layanan</a>
<h1 class="mb-4 text-xl font-bold text-slate-900">{{ $service->exists ? 'Edit layanan' : 'Layanan baru' }}</h1>

<form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="card space-y-3">
    @csrf
    @if ($service->exists) @method('PUT') @endif

    <div>
        <label class="label">Kategori</label>
        <select name="category_id" class="input" required>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('category_id', $service->category_id) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label">Nama layanan</label>
        <input class="input" name="name" value="{{ old('name', $service->name) }}" required>
        @error('name')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label">Deskripsi</label>
        <textarea class="input" name="description" rows="2">{{ old('description', $service->description) }}</textarea>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_address" value="1" @checked(old('requires_address', $service->requires_address))> Butuh alamat jemput dan tujuan (antar jemput)</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active))> Aktif</label>
    <button class="btn-primary w-full">Simpan layanan</button>
</form>

@if ($service->exists)
    <h2 class="mb-2 mt-8 font-semibold text-slate-900">Harga layanan</h2>
    <div class="space-y-3">
        @foreach ($service->prices as $p)
            <div class="card">
                <form method="POST" action="{{ route('admin.prices.update', $p) }}">
                    @csrf @method('PUT')
                    @include('admin.price-fields', ['p' => $p])
                    <button class="btn-primary btn-sm mt-3"><x-icon name="check" class="h-4 w-4" /> Simpan harga</button>
                </form>
                <form method="POST" action="{{ route('admin.prices.destroy', $p) }}" class="mt-2" onsubmit="return confirm('Hapus harga ini?')">
                    @csrf @method('DELETE')
                    <button class="btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> Hapus</button>
                </form>
            </div>
        @endforeach

        <div class="card border-dashed">
            <h3 class="mb-2 text-sm font-semibold text-brand-700">Tambah opsi harga</h3>
            <form method="POST" action="{{ route('admin.prices.store', $service) }}">
                @csrf
                @include('admin.price-fields', ['p' => new \App\Models\ServicePrice(['calc_type' => 'per_unit', 'unit' => 'pcs', 'is_active' => true])])
                <button class="btn-accent btn-sm mt-3"><x-icon name="plus" class="h-4 w-4" /> Tambah</button>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="mt-8" onsubmit="return confirm('Hapus layanan ini?')">
        @csrf @method('DELETE')
        <button class="btn-danger w-full">Hapus layanan</button>
    </form>
@endif
@endsection
