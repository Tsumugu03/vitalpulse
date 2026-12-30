@extends('layouts.app')
@section('title', 'Wearable')

@section('content')
<h1 class="text-xl font-bold">Data wearable</h1>
<p class="mt-1 text-sm text-slate-500">Impor dari Mi Smart Band 6 / Zepp Life, atau isi manual.</p>

@if (session('importErrors'))
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <p class="font-semibold">Baris yang dilewati:</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach (session('importErrors') as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mt-4 grid gap-4 md:grid-cols-2">
    <section class="card">
        <h2 class="font-semibold">Unggah file CSV</h2>
        <p class="mt-1 text-sm text-slate-500">Kolom: <code class="break-all">date, steps, sleep_minutes, avg_heart_rate, spo2</code>. Tanggal berformat YYYY-MM-DD. Tanggal yang sudah ada akan diperbarui. Maksimal 5 MB.</p>
        <a class="btn btn-ghost mt-3 w-full" href="{{ route('wearable.template') }}"><x-icon name="download" /> Download contoh template CSV</a>
        <form method="POST" action="{{ route('wearable.import') }}" enctype="multipart/form-data" class="mt-3 space-y-3"
              x-data="{ busy: false }" x-on:submit="busy = true">
            @csrf
            <input class="field text-sm" type="file" name="csv_file" accept=".csv,.txt,text/csv" required aria-label="File CSV">
            <button class="btn btn-primary w-full" x-bind:disabled="busy" x-text="busy ? 'Mengimpor…' : 'Impor CSV'">Impor CSV</button>
        </form>
    </section>

    <section class="card">
        <h2 class="font-semibold">Input manual</h2>
        <p class="mt-1 text-sm text-slate-500">Isi salah satu atau keduanya. Kolom kosong tidak menimpa data lama.</p>
        <form method="POST" action="{{ route('wearable.manual') }}" class="mt-3 space-y-3">
            @csrf
            <label class="block text-sm font-medium">Tanggal
                <input class="field mt-1" type="date" name="record_date" required max="{{ today()->toDateString() }}" value="{{ old('record_date', today()->toDateString()) }}">
            </label>
            <label class="block text-sm font-medium">Jumlah langkah
                <input class="field mt-1" type="number" inputmode="numeric" name="steps" min="0" max="100000" value="{{ old('steps') }}">
            </label>
            <label class="block text-sm font-medium">Rata-rata detak jantung (bpm)
                <input class="field mt-1" type="number" inputmode="numeric" name="avg_heart_rate" min="30" max="250" value="{{ old('avg_heart_rate') }}">
            </label>
            <button class="btn btn-primary w-full">Simpan</button>
        </form>
    </section>
</div>

<section class="card mt-4">
    <h2 class="font-semibold">14 data terakhir</h2>
    @if ($records->isEmpty())
        <p class="mt-2 text-sm text-slate-500">Belum ada data. Unggah CSV atau isi manual.</p>
    @else
        <div class="mt-2 overflow-x-auto">
            <table class="w-full min-w-[32rem] text-sm tabular-nums">
                <thead class="text-left text-slate-500">
                    <tr><th class="py-2">Tanggal</th><th>Langkah</th><th>Tidur (jam)</th><th>Detak</th><th>SpO2</th><th>Sumber</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($records as $r)
                        <tr>
                            <td class="py-2">{{ $r->record_date->format('d/m/Y') }}</td>
                            <td>{{ $r->steps !== null ? number_format($r->steps, 0, ',', '.') : '–' }}</td>
                            <td>{{ $r->sleep_minutes !== null ? number_format($r->sleep_minutes / 60, 1, ',', '.') : '–' }}</td>
                            <td>{{ $r->avg_heart_rate ?? '–' }}</td>
                            <td>{{ $r->spo2 !== null ? $r->spo2.'%' : '–' }}</td>
                            <td class="uppercase text-slate-500">{{ $r->source }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@include('partials.pairing')
@endsection
