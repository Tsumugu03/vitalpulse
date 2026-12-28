@extends('layouts.app')
@section('title', 'Check-in')

@section('content')
@php
    $selected = old('symptoms', $checkin?->symptoms ?? []);
    $scales = [
        'sleep_quality' => ['Kualitas tidur', ['Buruk', 'Kurang', 'Cukup', 'Baik', 'Sangat baik']],
        'stress_level' => ['Tingkat stres / beban tugas', ['Santai', 'Ringan', 'Sedang', 'Berat', 'Sangat berat']],
    ];
@endphp
<div class="mx-auto max-w-xl">
    <h1 class="text-xl font-bold">Check-in harian</h1>
    <p class="mt-1 text-sm text-slate-500">Kurang dari 1 menit.
        @if ($checkin) Data tanggal ini sudah ada; menyimpan akan memperbaruinya. @endif
    </p>

    <form method="POST" action="{{ route('checkin.store') }}" class="mt-4 space-y-4">
        @csrf
        <div class="card">
            <label class="block text-sm font-semibold">Tanggal
                {{-- Ganti tanggal memuat ulang halaman agar data lama tampil untuk diedit. --}}
                <input class="field mt-1" type="date" name="checkin_date" required max="{{ today()->toDateString() }}"
                       value="{{ old('checkin_date', $date) }}"
                       onchange="if (this.value) location.href = '{{ route('checkin.create') }}?date=' + this.value">
            </label>
        </div>

        <div class="card">
            <label class="block text-sm font-semibold">Durasi tidur (jam)
                <input class="field mt-1" type="number" name="sleep_hours" inputmode="decimal" min="0" max="24" step="0.1" required
                       placeholder="Contoh: 6.5" value="{{ old('sleep_hours', $checkin?->sleep_hours) }}">
            </label>
        </div>

        @foreach ($scales as $name => [$title, $labels])
            <fieldset class="card">
                <legend class="float-left mb-2 w-full text-sm font-semibold">{{ $title }}</legend>
                <div class="clear-both grid grid-cols-5 gap-1.5">
                    @foreach ($labels as $i => $label)
                        <label class="choice relative">
                            <input type="radio" name="{{ $name }}" value="{{ $i + 1 }}" required
                                   @checked((int) old($name, $checkin?->{$name}) === $i + 1)>
                            <span class="flex-col"><b>{{ $i + 1 }}</b><small class="text-[10px] leading-tight">{{ $label }}</small></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        <div class="card grid gap-3 sm:grid-cols-2">
            @foreach (['caffeine_cups' => ['Kafein (gelas)', 20], 'water_glasses' => ['Air putih (gelas)', 30]] as $name => [$title, $max])
                <div x-data="{ n: {{ (int) old($name, $checkin?->{$name} ?? 0) }} }">
                    <label for="{{ $name }}" class="block text-sm font-semibold">{{ $title }}</label>
                    <div class="mt-1 flex items-center gap-1">
                        <button type="button" class="btn btn-ghost px-3" x-on:click="n = Math.max(0, Number(n) - 1)" aria-label="Kurangi {{ $title }}">−</button>
                        <input id="{{ $name }}" class="field min-w-0 text-center" type="number" inputmode="numeric" name="{{ $name }}"
                               min="0" max="{{ $max }}" required x-model="n" value="{{ (int) old($name, $checkin?->{$name} ?? 0) }}">
                        <button type="button" class="btn btn-ghost px-3" x-on:click="n = Math.min({{ $max }}, Number(n) + 1)" aria-label="Tambah {{ $title }}">+</button>
                    </div>
                </div>
            @endforeach
        </div>

        <fieldset class="card" x-data
                  x-on:change="
                    const boxes = [...$el.querySelectorAll('input[type=checkbox]')];
                    if ($event.target.checked) boxes.forEach(b => {
                        if (b !== $event.target && ($event.target.value === 'tidak_ada' || b.value === 'tidak_ada')) b.checked = false;
                    });">
            <legend class="float-left mb-2 w-full text-sm font-semibold">Keluhan fisik hari ini</legend>
            <div class="clear-both grid grid-cols-2 gap-2">
                @foreach ($symptomOptions as $key => $label)
                    <label class="choice relative">
                        <input type="checkbox" name="symptoms[]" value="{{ $key }}" @checked(in_array($key, $selected, true))>
                        <span class="text-sm">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="card">
            <label class="block text-sm font-semibold">Catatan singkat (opsional)
                <textarea class="field mt-1" name="notes" rows="2" maxlength="500">{{ old('notes', $checkin?->notes) }}</textarea>
            </label>
        </div>

        <button class="btn btn-primary w-full">Simpan check-in</button>
    </form>

    @if ($recent->isNotEmpty())
        <div class="card mt-5">
            <h2 class="text-sm font-semibold">Check-in terakhir</h2>
            <ul class="mt-2 divide-y divide-slate-100 text-sm">
                @foreach ($recent as $row)
                    <li class="flex items-center justify-between py-2">
                        <span>{{ $row->checkin_date->format('d/m/Y') }} · skor <b>{{ $row->recovery_score }}</b></span>
                        <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('checkin.create', ['date' => $row->checkin_date->toDateString()]) }}">Edit</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
