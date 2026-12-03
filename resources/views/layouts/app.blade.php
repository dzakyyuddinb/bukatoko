<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BDR SYSTEM') - BDR SYSTEM</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-white font-sans text-slate-800 antialiased">
@php
    $user = auth()->user();
    $isAdmin = $user?->isAdmin();
    $cartCount = app(\App\Services\Cart::class)->count();
    $nav = $isAdmin
        ? [
            ['admin.dashboard', 'Dashboard', 'chart', 'admin.dashboard'],
            ['admin.argo', 'Argo', 'map-pin', 'admin.argo*'],
            ['admin.orders', 'Pesanan', 'receipt', 'admin.orders*'],
            ['admin.services', 'Layanan', 'tag', 'admin.services*'],
            ['admin.categories', 'Kategori', 'squares', 'admin.categories*'],
            ['home', 'Kasir', 'cart', 'home'],
        ]
        : [
            ['home', 'Layanan', 'home', 'home'],
            ['cart', 'Keranjang', 'cart', 'cart'],
            ['orders.index', 'Pesanan', 'receipt', 'orders.*'],
        ];
@endphp

<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-14 max-w-5xl items-center justify-between px-4">
        <a href="{{ $isAdmin ? route('admin.dashboard') : route('home') }}" class="flex items-center gap-2 font-bold tracking-tight text-brand-700">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-600 text-sm text-white">B</span>
            <span>BDR <span class="text-accent-500">SYSTEM</span></span>
        </a>

        @auth
            <nav class="hidden items-center gap-1 md:flex">
                @foreach ($nav as [$route, $label, $icon, $pattern])
                    <a href="{{ route($route) }}"
                       class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-50' }}">
                        <x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1">
                <a href="{{ route('cart') }}" class="relative rounded-lg p-2 text-slate-600 hover:bg-slate-50" aria-label="Keranjang">
                    <x-icon name="cart" class="h-6 w-6" />
                    @if ($cartCount)
                        <span class="absolute right-0 top-0 grid h-4 min-w-4 place-items-center rounded-full bg-accent-500 px-1 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-50" aria-label="Keluar" title="Keluar {{ $user->name }}">
                        <x-icon name="logout" class="h-6 w-6" />
                    </button>
                </form>
            </div>
        @else
            <div class="flex items-center gap-2">
                <a href="{{ route('cart') }}" class="relative rounded-lg p-2 text-slate-600 hover:bg-slate-50" aria-label="Keranjang">
                    <x-icon name="cart" class="h-6 w-6" />
                    @if ($cartCount)
                        <span class="absolute right-0 top-0 grid h-4 min-w-4 place-items-center rounded-full bg-accent-500 px-1 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </a>
                <a href="{{ route('login') }}" class="btn-outline btn-sm">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary btn-sm">Daftar</a>
            </div>
        @endauth
    </div>
</header>

<main class="mx-auto max-w-5xl px-4 pb-28 pt-5 md:pb-10">
    @if (session('success'))
        <div class="mb-4 flex items-center gap-2 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <x-icon name="check" class="h-4 w-4 shrink-0" /> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>

@auth
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white md:hidden">
        <div class="mx-auto grid max-w-md" style="grid-template-columns: repeat({{ count($nav) }}, minmax(0, 1fr))">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}"
                   class="flex flex-col items-center gap-0.5 py-2 {{ count($nav) > 5 ? 'text-[10px]' : 'text-[11px]' }} font-medium {{ request()->routeIs($pattern) ? 'text-brand-600' : 'text-slate-500' }}">
                    <x-icon :name="$icon" class="{{ count($nav) > 5 ? 'h-5 w-5' : 'h-6 w-6' }}" /> {{ $label }}
                </a>
            @endforeach
        </div>
    </nav>
@endauth

<script>
document.addEventListener('keydown', e => { if (e.target.matches('[data-int]') && ['.', ',', 'e', 'E', '-', '+'].includes(e.key)) e.preventDefault(); });
document.addEventListener('input', e => { if (e.target.matches('[data-int]')) e.target.value = e.target.value.replace(/\D/g, ''); });
</script>
@if (session('argo_clear'))
<script>try { localStorage.removeItem('bdr_argo_v1'); localStorage.removeItem('bdr_argo_v2'); } catch {}</script>
@endif
@stack('scripts')
</body>
</html>

