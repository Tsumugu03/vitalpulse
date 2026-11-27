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
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-teal-700"> Ingat saya
        </label>
        <button class="btn btn-primary w-full">Masuk</button>
    </form>

    <p class="mt-4 text-center text-sm">Belum punya akun? <a class="font-semibold text-teal-700" href="{{ route('register') }}">Daftar</a></p>
    @env('local')
        <p class="mt-2 text-center text-xs text-slate-400">Akun demo: mahasiswa@vitalpulse.test / password</p>
    @endenv
</div>
@endsection
