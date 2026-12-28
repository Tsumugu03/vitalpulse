<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Konsultasi {{ $user->name }} {{ $periodEnd->format('Y-m-d') }}</title>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    {{-- CSS cetak ditulis langsung agar tetap rapi bila CDN lambat. --}}
    <style>
        @page { size: A4; margin: 12mm; }
        body { font-family: system-ui, sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 3px 5px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .sheet { box-shadow: none !important; padding: 0 !important; margin: 0 !important; max-width: none !important; }
            tr, .keep { break-inside: avoid; }
            .table-wrap { overflow: visible !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900">
@php
    $fmt = fn ($v, $d = 0) => $v === null ? '–' : number_format($v, $d, ',', '.');
@endphp
<div class="no-print mx-auto flex max-w-3xl justify-between gap-2 p-4">
    <a class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm" href="{{ route('dashboard') }}">← Kembali</a>
    <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<article class="sheet mx-auto mb-6 max-w-3xl bg-white p-6 text-sm shadow">
    <header class="border-b-2 border-slate-800 pb-2">
        <h1 class="text-xl font-bold">Laporan Konsultasi Kesehatan Mahasiswa</h1>
        <p class="text-xs text-slate-600">VitalPulse Mahasiswa · Periode {{ $periodStart->format('d/m/Y') }} – {{ $periodEnd->format('d/m/Y') }} · Dibuat {{ $generatedAt->format('d/m/Y H:i') }}</p>
    </header>

    <section class="keep mt-3 grid grid-cols-2 gap-x-6">
        <p><b>Nama:</b> {{ $user->name }}</p>
        <p><b>Usia:</b> {{ $profile->age ?? '–' }}</p>
        <p><b>Fakultas:</b> {{ $profile->faculty ?? '–' }}</p>
        <p><b>Program studi:</b> {{ $profile->study_program ?? '–' }}</p>
        <p><b>Target tidur:</b> {{ $fmt($profile->target_sleep_hours, 1) }} jam</p>
        <p><b>Target langkah:</b> {{ $fmt($profile->target_steps) }}</p>
        <p class="col-span-2"><b>Riwayat kondisi (diisi sendiri):</b> {{ $profile->medical_notes ?: '–' }}</p>
    </section>

    @foreach ($redFlags as $flag)
        <div class="keep mt-3 border-2 border-rose-600 p-2"><b>Peringatan (3 hari terakhir): {{ $flag['title'] }}.</b> {{ $flag['message'] }}</div>
    @endforeach

    <section class="keep mt-4">
        <h2 class="mb-1 font-bold">Ringkasan 14 hari ({{ $summary['checkin_count'] }} hari terisi)</h2>
        <table>
            <tr><th>Skor rata-rata</th><td>{{ $fmt($summary['avg_score']) }} ({{ $summary['zone']['label'] }})</td><th>Tidur rata-rata</th><td>{{ $fmt($summary['avg_sleep'], 1) }} jam</td></tr>
            <tr><th>Stres rata-rata</th><td>{{ $fmt($summary['avg_stress'], 1) }} / 5</td><th>Langkah rata-rata</th><td>{{ $fmt($summary['avg_steps']) }}</td></tr>
            <tr><th>Kafein rata-rata</th><td>{{ $fmt($summary['avg_caffeine'], 1) }} gelas</td><th>Air rata-rata</th><td>{{ $fmt($summary['avg_water'], 1) }} gelas</td></tr>
            <tr><th>Detak rata-rata</th><td>{{ $fmt($summary['avg_heart_rate']) }} bpm</td><th>Tren langkah</th><td>{{ $summary['steps_trend'] }}</td></tr>
        </table>
    </section>

    <section class="keep mt-4">
        <h2 class="mb-1 font-bold">Tren skor harian</h2>
        <div class="table-wrap overflow-x-auto"><div style="min-width: 30rem">
        <div class="flex items-end gap-1 border-b border-slate-400" style="height: 110px">
            @foreach ($series as $row)
                <div class="flex flex-1 flex-col items-center justify-end" style="height: 100%">
                    <span style="font-size: 9px">{{ $row['score'] ?? '–' }}</span>
                    <div style="width: 70%; height: {{ (int) round(($row['score'] ?? 0) * 0.9) }}px; background: #2a78d6; border-radius: 3px 3px 0 0"></div>
                </div>
            @endforeach
        </div>
        <div class="flex gap-1">
            @foreach ($series as $row)
                <span class="flex-1 text-center" style="font-size: 9px">{{ $row['label'] }}</span>
            @endforeach
        </div>
        </div></div>
    </section>

    <section class="keep mt-4">
        <h2 class="mb-1 font-bold">Daftar keluhan (jumlah hari)</h2>
        @if ($summary['top_symptoms'])
            <table>
                <tr><th>Keluhan</th><th>Jumlah hari</th><th>Tanggal</th></tr>
                @foreach ($summary['top_symptoms'] as $label => $count)
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ $count }}</td>
                        <td>{{ $series->filter(fn ($r) => in_array($label, $r['symptoms'], true))->pluck('label')->implode(', ') }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p>Tidak ada keluhan yang dicatat.</p>
        @endif
    </section>

    <section class="mt-4">
        <h2 class="mb-1 font-bold">Rincian harian</h2>
        <div class="table-wrap overflow-x-auto">
            <table style="font-size: 11px">
                <thead><tr><th>Tgl</th><th>Skor</th><th>Tidur (jam)</th><th>Kualitas</th><th>Stres</th><th>Kafein</th><th>Air</th><th>Langkah</th><th>Detak</th><th>SpO2</th></tr></thead>
                <tbody>
                    @foreach ($series as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td>{{ $fmt($row['score']) }}</td>
                            <td>{{ $fmt($row['sleep_hours'], 1) }}</td>
                            <td>{{ $fmt($row['sleep_quality']) }}</td>
                            <td>{{ $fmt($row['stress']) }}</td>
                            <td>{{ $fmt($row['caffeine']) }}</td>
                            <td>{{ $fmt($row['water']) }}</td>
                            <td>{{ $fmt($row['steps']) }}</td>
                            <td>{{ $fmt($row['heart_rate']) }}</td>
                            <td>{{ $fmt($row['spo2']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($series->whereNotNull('notes')->isNotEmpty())
        <section class="mt-4">
            <h2 class="mb-1 font-bold">Catatan harian</h2>
            <ul>
                @foreach ($series->whereNotNull('notes') as $row)
                    <li class="break-words"><b>{{ $row['label'] }}:</b> {{ $row['notes'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="keep mt-4">
        <h2 class="mb-1 font-bold">Catatan tenaga kesehatan</h2>
        <div class="border border-slate-400" style="height: 90px"></div>
    </section>

    <p class="mt-3 text-xs text-slate-600">Data dilaporkan sendiri dan/atau berasal dari perangkat konsumen. Skor adalah aturan skrining gaya hidup yang belum divalidasi klinis dan bukan diagnosis medis.</p>
</article>
</body>
</html>
