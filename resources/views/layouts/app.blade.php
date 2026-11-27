<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · VitalPulse Mahasiswa</title>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <style>
        [x-cloak] { display: none !important; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 1rem; }
        .field { display: block; width: 100%; border: 1px solid #cbd5e1; border-radius: .75rem; padding: .625rem .75rem; background: #fff; font-size: 1rem; }
        .field:focus { outline: 2px solid #0d9488; outline-offset: 1px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border-radius: .75rem; padding: .625rem 1rem; font-weight: 600; min-height: 44px; }
        .btn-primary { background: #0f766e; color: #fff; }
        .btn-primary:hover { background: #115e59; }
        .btn-ghost { border: 1px solid #cbd5e1; background: #fff; color: #334155; }
        .choice input { position: absolute; opacity: 0; width: 1px; height: 1px; }
        .choice span { display: flex; align-items: center; justify-content: center; text-align: center; min-height: 44px; border: 1px solid #cbd5e1; border-radius: .75rem; background: #fff; padding: .5rem; cursor: pointer; }
        .choice input:checked + span { background: #0f766e; border-color: #0f766e; color: #fff; font-weight: 600; }
        .choice input:focus-visible + span { outline: 2px solid #0d9488; outline-offset: 2px; }
    </style>
    @stack('scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
@php
    $nav = [
        ['route' => 'dashboard', 'label' => 'Beranda', 'icon' => '🏠'],
        ['route' => 'checkin.create', 'label' => 'Check-in', 'icon' => '📝'],
        ['route' => 'wearable.index', 'label' => 'Wearable', 'icon' => '⌚'],
        ['route' => 'report', 'label' => 'Laporan', 'icon' => '📄'],
        ['route' => 'profile.edit', 'label' => 'Profil', 'icon' => '👤'],
    ];
@endphp
<header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3">
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex items-center gap-2 font-bold text-teal-800">
            <span aria-hidden="true">💓</span> VitalPulse <span class="font-normal text-slate-500">Mahasiswa</span>
        </a>
        @auth
            <div class="flex items-center gap-1">
                <nav class="hidden items-center gap-1 md:flex" aria-label="Menu utama">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}"
                           class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs($item['route']) ? 'bg-teal-50 font-semibold text-teal-800' : 'text-slate-600 hover:bg-slate-100' }}">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100">Keluar</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main class="mx-auto max-w-5xl px-4 pb-28 pt-5 md:pb-10">
    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>

@auth
    <nav class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Menu bawah">
        @foreach ($nav as $item)
            <a href="{{ route($item['route']) }}"
               class="flex flex-col items-center py-2 text-[11px] {{ request()->routeIs($item['route']) ? 'font-semibold text-teal-800' : 'text-slate-500' }}">
                <span class="text-lg" aria-hidden="true">{{ $item['icon'] }}</span>{{ $item['label'] }}
            </a>
        @endforeach
    </nav>
@endauth
</body>
</html>
