@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="mx-auto max-w-sm pt-6">
    <h1 class="text-2xl font-bold text-brand-700">Daftar</h1>
    <p class="mb-6 mt-1 text-sm text-slate-500">Buat akun customer baru.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        @foreach ([['name','Nama lengkap','text'],['email','Email','email'],['phone','No. HP / WhatsApp','tel']] as [$n,$l,$t])
            <div>
                <label class="label" for="{{ $n }}">{{ $l }}</label>
                <input class="input" id="{{ $n }}" type="{{ $t }}" name="{{ $n }}" value="{{ old($n) }}" required>
                @error($n)<p class="err">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div>
            <label class="label" for="password">Password</label>
            <input class="input" id="password" type="password" name="password" required>
            @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi password</label>
            <input class="input" id="password_confirmation" type="password" name="password_confirmation" required>
        </div>
        <button class="btn-primary w-full">Daftar</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-accent-600">Masuk</a></p>
</div>
@endsection
