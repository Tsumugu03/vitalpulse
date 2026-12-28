@extends('layouts.app')
@section('title', 'Pantau kelelahanmu')

@section('full')
@php
    $features = [
        ['01', 'Check-in', 'Satu menit sehari: tidur, stres, kafein, air putih, dan keluhan fisik. Bisa diisi ulang untuk hari yang terlewat.'],
        ['02', 'Wearable', 'Impor CSV Zepp Life atau Mi Band, atau sinkron otomatis dari aplikasi Android VitalPulse Sync lewat Health Connect.'],
        ['03', 'Skor kebugaran', 'Skor 0–100 dengan rumus terbuka, zona mingguan, dan peringatan bila pola tidur dan stresmu memburuk.'],
        ['04', 'AI Coach', 'Asisten yang membaca data 7 harimu dan menjawab soal begadang, stres kuliah, gizi anak kos, dan angka vital.'],
    ];
    $steps = [
        ['Isi', 'Check-in harian, kurang dari satu menit.'],
        ['Hubungkan', 'Impor CSV atau pasang aplikasi Android untuk sinkron otomatis.'],
        ['Baca', 'Lihat skor, tren 14 hari, dan tanya Coach bila ada yang janggal.'],
    ];
    $faqs = [
        ['Apakah ini alat diagnosis?', 'Bukan. VitalPulse adalah alat skrining gaya hidup. Skor dan saran tidak menggantikan pemeriksaan tenaga kesehatan. Untuk keadaan darurat hubungi 119.'],
        ['Perangkat apa yang didukung?', 'Data bisa diimpor lewat CSV (format standar atau ekspor Zepp Life) dan, di Android, lewat Health Connect melalui aplikasi VitalPulse Sync.'],
        ['Data apa yang dikirim ke AI?', 'Hanya ringkasan angka kesehatan 7 hari, pesan chat, dan beberapa pesan sebelumnya. Nama, email, dan catatan harianmu tidak dikirim.'],
        ['Bagaimana memasang aplikasi Android?', 'Unduh file APK dari tombol di halaman ini, lalu izinkan instalasi dari sumber tidak dikenal (Unknown Sources) untuk browser yang kamu pakai.'],
    ];
@endphp

<div class="mx-auto max-w-5xl px-4">
    <section class="grid gap-10 border-b border-slate-200 py-14 md:grid-cols-5 md:py-20">
        <div class="md:col-span-3">
            <p class="eyebrow">Skrining kelelahan mahasiswa</p>
            <h1 class="mt-4 text-4xl font-extrabold leading-[1.05] sm:text-5xl">Kelelahan terlihat di datamu sebelum terasa di kuliah.</h1>
            <p class="mt-5 max-w-xl text-base leading-7 text-slate-600">Catat tidur, stres, dan aktivitasmu, gabungkan dengan data wearable, lalu baca polanya dalam satu skor yang jelas.</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('login') }}" class="btn btn-primary">Masuk <x-icon name="arrow" /></a>
                <a href="{{ route('register') }}" class="btn btn-ghost">Buat akun</a>
                <a href="{{ config('services.vitalpulse.apk_url') }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 px-2 py-2 text-sm font-semibold text-slate-700 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">
                    <x-icon name="download" /> Unduh APK Android
                </a>
            </div>
        </div>
        <aside class="md:col-span-2" aria-label="Contoh tampilan skor">
            <div class="card">
                <p class="eyebrow">Contoh tampilan · 7 hari</p>
                <p class="num mt-4 text-6xl font-semibold">77<span class="text-xl font-normal text-slate-400">/100</span></p>
                <p class="mt-1 flex items-center gap-2 text-sm font-semibold"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>Optimal</p>
                <dl class="num mt-5 divide-y divide-slate-200 border-t border-slate-200 text-sm">
                    <div class="flex justify-between py-2"><dt class="font-sans text-slate-500">Tidur</dt><dd>7,1 jam</dd></div>
                    <div class="flex justify-between py-2"><dt class="font-sans text-slate-500">Langkah</dt><dd>6.480</dd></div>
                    <div class="flex justify-between py-2"><dt class="font-sans text-slate-500">Detak</dt><dd>74 bpm</dd></div>
                    <div class="flex justify-between py-2"><dt class="font-sans text-slate-500">SpO2</dt><dd>98%</dd></div>
                </dl>
            </div>
        </aside>
    </section>

    <section class="py-14" aria-labelledby="fitur">
        <h2 id="fitur" class="eyebrow">Fitur</h2>
        <div class="mt-4 divide-y divide-slate-200 border-y border-slate-200">
            @foreach ($features as [$no, $title, $text])
                <div class="grid gap-2 py-6 sm:grid-cols-12 sm:gap-6">
                    <span class="num text-sm text-slate-400 sm:col-span-1">{{ $no }}</span>
                    <h3 class="text-xl font-bold sm:col-span-4">{{ $title }}</h3>
                    <p class="text-slate-600 sm:col-span-7">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="border-b border-slate-200 pb-14" aria-labelledby="cara">
        <h2 id="cara" class="eyebrow">Cara kerja</h2>
        <ol class="mt-4 grid gap-8 sm:grid-cols-3">
            @foreach ($steps as $i => [$title, $text])
                <li class="border-t-2 border-slate-900 pt-4">
                    <span class="num text-sm text-slate-400">0{{ $i + 1 }}</span>
                    <h3 class="mt-1 text-lg font-bold">{{ $title }}</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="py-14" aria-labelledby="faq">
        <h2 id="faq" class="eyebrow">Pertanyaan umum</h2>
        <div class="mt-4 divide-y divide-slate-200 border-y border-slate-200">
            @foreach ($faqs as [$q, $a])
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold">
                        {{ $q }}<span class="num text-slate-400 group-open:hidden">+</span><span class="num hidden text-slate-400 group-open:inline">−</span>
                    </summary>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
</div>

<footer class="border-t border-slate-200">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-4 py-6 text-xs text-slate-500">
        <span class="flex items-center gap-2 font-bold text-slate-900"><x-icon name="pulse" class="h-4 w-4 text-emerald-700" /> VitalPulse</span>
        <span>Alat skrining gaya hidup, bukan diagnosis medis. Darurat: 119.</span>
    </div>
</footer>
@endsection
