@extends('layouts.app')
@section('title', 'Dashboard')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    function healthCharts(series) {
        // Objek Chart disimpan di luar state Alpine agar tidak dibungkus Proxy.
        const charts = [];
        if (typeof Chart !== 'undefined') { Chart.defaults.font.family = "'JetBrains Mono', monospace"; Chart.defaults.font.size = 11; Chart.defaults.color = '#64748B'; }

        return {
            days: 14,
            failed: false,
            init() {
                if (typeof Chart === 'undefined') { this.failed = true; return; }
                this.$nextTick(() => this.draw());
            },
            setDays(days) {
                this.days = days;
                const rows = series.slice(-days);
                charts.forEach(({ chart, key }) => {
                    chart.data.labels = rows.map(r => r.label);
                    chart.data.datasets[0].data = rows.map(r => r[key]);
                    chart.update();
                });
            },
            draw() {
                const rows = series.slice(-this.days);
                const make = (ref, key, label, color, type, y) => {
                    const chart = new Chart(this.$refs[ref], {
                        type,
                        data: {
                            labels: rows.map(r => r.label),
                            datasets: [{
                                label, data: rows.map(r => r[key]),
                                borderColor: color, backgroundColor: color,
                                borderWidth: type === 'line' ? 1.5 : 0, pointRadius: 3, pointHoverRadius: 5,
                                borderRadius: 2, maxBarThickness: 20, clip: false, tension: 0, spanGaps: false,
                            }],
                        },
                        options: {
                            responsive: true, maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: { legend: { display: false } },
                            layout: { padding: { top: 6, right: 6 } },
                            scales: {
                                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                                y: Object.assign({ grid: { color: '#E2E8F0' }, afterFit: s => { s.width = 44; } }, y),
                            },
                        },
                    });
                    charts.push({ chart, key });
                };
                make('score', 'score', 'Skor', '#047857', 'line', { min: 0, max: 100 });
                make('sleep', 'sleep_hours', 'Tidur (jam)', '#0F172A', 'bar', { beginAtZero: true });
                make('stress', 'stress', 'Stres (1–5)', '#B45309', 'line', { min: 1, max: 5, ticks: { stepSize: 1 } });
                make('steps', 'steps', 'Langkah', '#047857', 'bar', { beginAtZero: true, ticks: { callback: v => v >= 1000 ? (v / 1000) + 'rb' : v } });
                make('heart', 'heart_rate', 'Detak jantung (bpm)', '#0F172A', 'line', { grace: '15%' });
            },
        };
    }
</script>
@endpush

@section('content')
@php
    $zoneDots = ['emerald' => 'bg-emerald-600', 'amber' => 'bg-amber-500', 'rose' => 'bg-rose-600', 'slate' => 'bg-slate-400'];
    $zone = $summary['zone'];
    $fmt = fn ($v, $d = 0) => $v === null ? '–' : number_format($v, $d, ',', '.');
@endphp

@foreach ($redFlags as $flag)
    <div class="mb-3 flex gap-3 rounded-lg border border-rose-400 bg-white p-4 text-rose-900" role="alert">
        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
        <div>
            <p class="font-semibold">{{ $flag['title'] }}</p>
            <p class="mt-1 text-sm">{{ $flag['message'] }}</p>
        </div>
    </div>
@endforeach

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="eyebrow">7 hari terakhir · <span class="num">{{ $summary['checkin_count'] }}</span> check-in</p>
        <h1 class="mt-1 text-2xl font-extrabold">Halo, {{ $user->name }}</h1>
    </div>
    <a class="btn btn-primary" href="{{ route('checkin.create') }}"><x-icon name="plus" /> {{ $todayCheckin ? 'Edit check-in hari ini' : 'Check-in hari ini' }}</a>
</div>

<section class="mt-5 grid grid-cols-2 overflow-hidden rounded-lg border border-slate-200 bg-white lg:grid-cols-4">
    <div class="border-b border-r border-slate-200 p-4 lg:border-b-0">
        <p class="eyebrow">Skor</p>
        <p class="num mt-2 text-3xl font-semibold">{{ $fmt($summary['avg_score']) }}<span class="text-sm font-normal text-slate-400">/100</span></p>
        <p class="mt-1 text-xs text-slate-500">rata-rata harian</p>
    </div>
    <div class="border-b border-slate-200 p-4 lg:border-b-0 lg:border-r">
        <p class="eyebrow">Tidur</p>
        <p class="num mt-2 text-3xl font-semibold">{{ $fmt($summary['avg_sleep'], 1) }}<span class="text-sm font-normal text-slate-400"> jam</span></p>
        <p class="mt-1 text-xs text-slate-500">target <span class="num">{{ $fmt($profile->target_sleep_hours, 1) }}</span> jam</p>
    </div>
    <div class="border-r border-slate-200 p-4">
        <p class="eyebrow">Langkah</p>
        <p class="num mt-2 text-3xl font-semibold">{{ $fmt($summary['avg_steps']) }}</p>
        <p class="mt-1 text-xs text-slate-500">target <span class="num">{{ $fmt($profile->target_steps) }}</span> · tren {{ $summary['steps_trend'] }}</p>
    </div>
    <div class="p-4">
        <p class="eyebrow">Zona</p>
        <p class="mt-2 flex items-center gap-2 text-lg font-bold leading-tight"><span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $zoneDots[$zone['color']] }}"></span>{{ $zone['label'] }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $zone['advice'] }}</p>
    </div>
</section>

@if ($summary['top_symptoms'])
    <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="eyebrow">Keluhan tersering</span>
        @foreach (array_slice($summary['top_symptoms'], 0, 4, true) as $label => $count)
            <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs">{{ $label }} <span class="num text-slate-500">{{ $count }}×</span></span>
        @endforeach
    </div>
@endif

<div x-data="healthCharts({{ Illuminate\Support\Js::from($series) }})" class="mt-8">
    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
        <h2 class="text-lg font-bold">Tren</h2>
        <div class="inline-flex overflow-hidden rounded-lg border border-slate-300" role="group" aria-label="Rentang grafik">
            @foreach ([7, 14] as $n)
                <button type="button" class="num px-3 py-1.5 text-xs" x-on:click="setDays({{ $n }})"
                        x-bind:class="days === {{ $n }} ? 'bg-slate-900 text-white' : 'bg-white text-slate-600'"
                        x-bind:aria-pressed="days === {{ $n }}">{{ $n }} hari</button>
            @endforeach
        </div>
    </div>
    <p x-show="failed" x-cloak class="mt-2 text-sm text-rose-700">Grafik gagal dimuat (CDN tidak terjangkau). Lihat tabel data di bawah.</p>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="card min-w-0 lg:col-span-2">
            <h3 class="eyebrow">Skor kebugaran harian</h3>
            <div class="relative mt-3 h-52"><canvas x-ref="score" role="img" aria-label="Grafik skor kebugaran harian"></canvas></div>
        </section>
        <section class="card min-w-0">
            <h3 class="eyebrow">Tidur (jam)</h3>
            <div class="relative mt-3 h-40"><canvas x-ref="sleep" role="img" aria-label="Grafik durasi tidur"></canvas></div>
            <h3 class="eyebrow mt-5">Stres (1–5)</h3>
            <div class="relative mt-3 h-32"><canvas x-ref="stress" role="img" aria-label="Grafik tingkat stres"></canvas></div>
        </section>
        <section class="card min-w-0">
            <h3 class="eyebrow">Langkah</h3>
            <div class="relative mt-3 h-40"><canvas x-ref="steps" role="img" aria-label="Grafik langkah harian"></canvas></div>
            <h3 class="eyebrow mt-5">Detak jantung (bpm)</h3>
            <div class="relative mt-3 h-32"><canvas x-ref="heart" role="img" aria-label="Grafik detak jantung"></canvas></div>
        </section>
    </div>

    <details class="card mt-4">
        <summary class="cursor-pointer text-sm font-semibold">Tabel data 14 hari</summary>
        <div class="mt-3 overflow-x-auto">
            <table class="num w-full min-w-[30rem] text-sm">
                <thead class="text-left text-xs font-normal uppercase tracking-wider text-slate-500">
                    <tr><th class="py-2 font-normal">Tanggal</th><th class="font-normal">Skor</th><th class="font-normal">Tidur</th><th class="font-normal">Stres</th><th class="font-normal">Langkah</th><th class="font-normal">Detak</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($series->reverse() as $row)
                        <tr>
                            <td class="py-1.5">{{ $row['label'] }}</td>
                            <td>{{ $fmt($row['score']) }}</td>
                            <td>{{ $fmt($row['sleep_hours'], 1) }}</td>
                            <td>{{ $fmt($row['stress']) }}</td>
                            <td>{{ $fmt($row['steps']) }}</td>
                            <td>{{ $fmt($row['heart_rate']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>

@include('partials.assistant')

<a class="btn btn-ghost mt-4 w-full" href="{{ route('report') }}"><x-icon name="file" /> Laporan konsultasi</a>
@endsection
