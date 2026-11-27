@extends('layouts.app')
@section('title', 'Profil')

@section('content')
<div class="mx-auto max-w-xl">
    <h1 class="text-xl font-bold">Profil kesehatan</h1>
    <p class="mt-1 text-sm text-slate-500">Target di bawah dipakai untuk menghitung skor harianmu.</p>

    <form method="POST" action="{{ route('profile.update') }}" class="card mt-4 grid gap-4 sm:grid-cols-2">
        @csrf
        @method('PUT')
        <label class="block text-sm font-medium sm:col-span-2">Nama
            <input class="field mt-1" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
        </label>
        <label class="block text-sm font-medium">Usia
            <input class="field mt-1" type="number" name="age" min="15" max="80" value="{{ old('age', $profile->age) }}">
        </label>
        <label class="block text-sm font-medium">Fakultas
            <input class="field mt-1" name="faculty" maxlength="100" value="{{ old('faculty', $profile->faculty) }}">
        </label>
        <label class="block text-sm font-medium sm:col-span-2">Program studi
            <input class="field mt-1" name="study_program" maxlength="100" value="{{ old('study_program', $profile->study_program) }}">
        </label>
        <label class="block text-sm font-medium">Target tidur (jam)
            <input class="field mt-1" type="number" name="target_sleep_hours" min="4" max="12" step="0.1" required value="{{ old('target_sleep_hours', $profile->target_sleep_hours) }}">
        </label>
        <label class="block text-sm font-medium">Target langkah harian
            <input class="field mt-1" type="number" name="target_steps" min="1000" max="50000" step="1" required value="{{ old('target_steps', $profile->target_steps) }}">
        </label>
        <label class="block text-sm font-medium sm:col-span-2">Riwayat kondisi ringan (opsional)
            <textarea class="field mt-1" name="medical_notes" rows="3" maxlength="1000" placeholder="Contoh: maag, migrain, alergi">{{ old('medical_notes', $profile->medical_notes) }}</textarea>
        </label>
        <button class="btn btn-primary sm:col-span-2">Simpan profil</button>
    </form>
</div>
@endsection
