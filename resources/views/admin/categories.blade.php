@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
<h1 class="mb-4 text-xl font-bold text-slate-900">Kategori layanan</h1>

<form method="POST" action="{{ route('admin.categories.store') }}" class="card mb-5 space-y-3">
    @csrf
    <h2 class="font-semibold text-slate-900">Tambah kategori</h2>
    <input class="input" name="name" placeholder="Nama kategori" value="{{ old('name') }}" required>
    @error('name')<p class="err">{{ $message }}</p>@enderror
    <div class="flex items-center gap-3">
        <select name="icon" class="input">
            @foreach (\App\Models\Category::ICONS as $ic)<option value="{{ $ic }}">Ikon: {{ $ic }}</option>@endforeach
        </select>
        <label class="flex shrink-0 items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
    </div>
    <button class="btn-primary w-full">Simpan</button>
</form>

<div class="space-y-3">
    @foreach ($categories as $c)
        <div class="card">
            <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="space-y-3">
                @csrf @method('PUT')
                <div class="flex items-center gap-2">
                    <x-icon :name="$c->icon" class="h-6 w-6 shrink-0 text-brand-600" />
                    <input class="input" name="name" value="{{ $c->name }}" required>
                </div>
                <div class="flex items-center gap-3">
                    <select name="icon" class="input">
                        @foreach (\App\Models\Category::ICONS as $ic)<option value="{{ $ic }}" @selected($c->icon === $ic)>Ikon: {{ $ic }}</option>@endforeach
                    </select>
                    <label class="flex shrink-0 items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> Aktif</label>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-500">{{ $c->services_count }} layanan</span>
                    <button class="btn-outline btn-sm">Simpan</button>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="mt-2 border-t border-slate-100 pt-2 text-right"
                  onsubmit="return confirm('Hapus kategori beserta semua layanannya?')">
                @csrf @method('DELETE')
                <button class="btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> Hapus</button>
            </form>
        </div>
    @endforeach
</div>
@endsection
