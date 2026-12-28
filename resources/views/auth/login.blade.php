@extends('layouts.app')
@section('title', 'Masuk')

@section('content')
<div class="mx-auto max-w-sm pt-4">
    <h1 class="text-2xl font-bold">Masuk</h1>
    <p class="mt-1 text-sm text-slate-500">Pantau tidur, stres, dan kebugaranmu.</p>

    <form method="POST" action="{{ route('login.store') }}" class="card mt-5 space-y-4">
        @csrf
        <label class="block text-sm font-medium">Email
            <input class="field mt-1" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        <label class="block text-sm font-medium">Kata sandi
            <input class="field mt-1" type="password" name="password" required autocomplete="current-password">
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-emerald-700"> Ingat saya
        </label>
        @include('partials.turnstile')
        <button class="btn btn-primary w-full">Masuk</button>

        @if (filled(config('services.google.client_id')))
            <div class="flex items-center gap-3 text-xs text-slate-400">
                <span class="h-px flex-1 bg-slate-200"></span>atau<span class="h-px flex-1 bg-slate-200"></span>
            </div>
            <a href="{{ route('google.redirect') }}" class="btn btn-ghost flex w-full items-center justify-center gap-2">
                <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.5 17.7 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/>
                    <path fill="#FBBC05" d="M10.5 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.9-6.1z"/>
                    <path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.8 2.3-8.4 2.3-6.3 0-11.6-4-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/>
                </svg>
                Masuk dengan Google
            </a>
        @endif
    </form>

    <p class="mt-4 text-center text-sm">Belum punya akun? <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('register') }}">Daftar</a></p>
    @env('local')
        <p class="mt-2 text-center text-xs text-slate-400">Akun demo: mahasiswa@vitalpulse.test / password</p>
    @endenv
</div>
@endsection
