@extends('layouts.app')
@section('title', 'Layanan')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold text-slate-900">Katalog layanan</h1>
    <a href="{{ route('admin.services.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Layanan</a>
</div>

<div class="grid gap-3 md:grid-cols-2">
    @foreach ($services as $s)
        <a href="{{ route('admin.services.edit', $s) }}" class="card hover:border-brand-200">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-accent-600">{{ $s->category->name }}</p>
                    <p class="font-semibold text-slate-900">{{ $s->name }}</p>
                </div>
                @unless ($s->is_active)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-500">Nonaktif</span>@endunless
            </div>
            <ul class="mt-2 space-y-0.5 text-sm text-slate-500">
                @foreach ($s->prices as $p)
                    <li>{{ $p->label }}: <span class="font-medium text-slate-700">{{ $p->describe() }}</span></li>
                @endforeach
            </ul>
        </a>
    @endforeach
</div>
@endsection
