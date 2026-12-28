@extends('layouts.app')
@section('title', 'Daftar')

@section('content')
<div class="mx-auto max-w-sm pt-4">
    <h1 class="text-2xl font-bold">Buat akun</h1>
    <p class="mt-1 text-sm text-slate-500">Setelah ini kamu bisa melengkapi profil kesehatan.</p>

    <form method="POST" action="{{ route('register.store') }}" class="card mt-5 space-y-4">
        @csrf
        <label class="block text-sm font-medium">Nama
            <input class="field mt-1" type="text" name="name" value="{{ old('name') }}" maxlength="100" required autofocus autocomplete="name">
        </label>
        <label class="block text-sm font-medium">Email
            <input class="field mt-1" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
        </label>
        <label class="block text-sm font-medium">Kata sandi (minimal 8 karakter)
            <input class="field mt-1" type="password" name="password" minlength="8" required autocomplete="new-password">
        </label>
        <label class="block text-sm font-medium">Ulangi kata sandi
            <input class="field mt-1" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
        </label>
        @include('partials.turnstile')
        <button class="btn btn-primary w-full">Daftar</button>
    </form>

    <p class="mt-4 text-center text-sm">Sudah punya akun? <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('login') }}">Masuk</a></p>
</div>
@endsection
