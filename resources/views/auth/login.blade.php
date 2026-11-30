@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="mx-auto max-w-sm pt-6">
    <h1 class="text-2xl font-bold text-brand-700">Masuk</h1>
    <p class="mb-6 mt-1 text-sm text-slate-500">Masuk untuk memesan layanan BDR SYSTEM.</p>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="email">Email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input class="input" id="password" type="password" name="password" required>
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya
        </label>
        <button class="btn-primary w-full">Masuk</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-accent-600">Daftar</a></p>
</div>
@endsection
