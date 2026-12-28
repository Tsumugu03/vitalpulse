<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · VitalPulse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = { theme: { extend: { fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
        } } } };
    </script>
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; background: #F8FAFC; color: #0F172A; }
        h1, h2, h3 { letter-spacing: -0.025em; }
        .num { font-family: 'JetBrains Mono', ui-monospace, monospace; font-variant-numeric: tabular-nums; letter-spacing: -0.02em; }
        .eyebrow { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: .6875rem; letter-spacing: .08em; text-transform: uppercase; color: #64748B; }
        .card { background: #fff; border: 1px solid #E2E8F0; border-radius: .5rem; padding: 1.25rem; }
        .field { display: block; width: 100%; border: 1px solid #CBD5E1; border-radius: .5rem; padding: .625rem .75rem; background: #fff; font-size: 1rem; color: #0F172A; }
        .field:focus { outline: 2px solid #047857; outline-offset: 1px; border-color: #047857; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border-radius: .5rem; padding: .625rem 1rem; font-weight: 600; font-size: .9375rem; min-height: 44px; transition: background-color .15s, border-color .15s; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .btn-primary { background: #047857; color: #fff; border: 1px solid #047857; }
        .btn-primary:hover { background: #065F46; border-color: #065F46; }
        .btn-ghost { border: 1px solid #CBD5E1; background: #fff; color: #0F172A; }
        .btn-ghost:hover { border-color: #0F172A; }
        .btn:focus-visible, a:focus-visible, button:focus-visible, summary:focus-visible { outline: 2px solid #047857; outline-offset: 2px; }
        .choice input { position: absolute; opacity: 0; width: 1px; height: 1px; }
        .choice span { display: flex; align-items: center; justify-content: center; text-align: center; min-height: 44px; border: 1px solid #CBD5E1; border-radius: .5rem; background: #fff; padding: .5rem; cursor: pointer; }
        .choice input:checked + span { background: #0F172A; border-color: #0F172A; color: #fff; font-weight: 600; }
        .choice input:focus-visible + span { outline: 2px solid #047857; outline-offset: 2px; }
    </style>
    @stack('scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen antialiased">
@php
    $nav = [
        ['route' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home'],
        ['route' => 'checkin.create', 'label' => 'Check-in', 'icon' => 'checkin'],
        ['route' => 'wearable.index', 'label' => 'Wearable', 'icon' => 'watch'],
        ['route' => 'report', 'label' => 'Laporan', 'icon' => 'file'],
        ['route' => 'profile.edit', 'label' => 'Profil', 'icon' => 'user'],
    ];
@endphp
<header class="sticky top-0 z-20 border-b border-slate-200 bg-[#F8FAFC]">
    <div class="mx-auto flex h-14 max-w-5xl items-center justify-between gap-3 px-4">
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="flex items-center gap-2 text-[15px] font-extrabold tracking-tight text-slate-900">
            <x-icon name="pulse" class="h-5 w-5 text-emerald-700" /> VitalPulse
        </a>
        @auth
            <div class="flex items-center gap-1">
                <nav class="hidden items-center md:flex" aria-label="Menu utama">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif
                           class="border-b-2 px-3 py-[17px] text-sm {{ request()->routeIs($item['route']) ? 'border-slate-900 font-semibold text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-900' }}">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="px-3 py-2 text-sm text-slate-500 hover:text-slate-900">Keluar</button>
                </form>
            </div>
        @else
            <div class="flex items-center gap-1 text-sm">
                <a href="{{ route('login') }}" class="px-3 py-2 font-medium text-slate-600 hover:text-slate-900">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary !min-h-9 !px-3 !py-1.5 text-sm">Daftar</a>
            </div>
        @endauth
    </div>
</header>

@hasSection('full')
    @yield('full')
@else
<main class="mx-auto max-w-5xl px-4 pb-28 pt-6 md:pb-12">
    @if (session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-white px-4 py-3 text-sm text-emerald-900" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-300 bg-white px-4 py-3 text-sm text-rose-900" role="alert">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
@endif

@auth
    <nav class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-slate-200 bg-[#F8FAFC] pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Menu bawah">
        @foreach ($nav as $item)
            <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif
               class="flex flex-col items-center gap-1 py-2.5 text-[11px] {{ request()->routeIs($item['route']) ? 'font-semibold text-slate-900' : 'text-slate-500' }}">
                <x-icon :name="$item['icon']" class="h-5 w-5" />{{ $item['label'] }}
            </a>
        @endforeach
    </nav>
@endauth
</body>
</html>
