@extends('layouts.app')
@section('title', 'Dashboard')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    function healthCharts(series) {
        // Objek Chart disimpan di luar state Alpine agar tidak dibungkus Proxy.
        const charts = [];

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
                                borderWidth: type === 'line' ? 2 : 0, pointRadius: 4, pointHoverRadius: 6,
                                borderRadius: 4, maxBarThickness: 24, clip: false, tension: 0, spanGaps: false,
                            }],
                        },
                        options: {
                            responsive: true, maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: { legend: { display: false } },
                            layout: { padding: { top: 6, right: 6 } },
                            scales: {
                                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                                y: Object.assign({ grid: { color: '#e2e8f0' }, afterFit: s => { s.width = 44; } }, y),
                            },
                        },
                    });
                    charts.push({ chart, key });
                };
                make('score', 'score', 'Skor', '#2a78d6', 'line', { min: 0, max: 100 });
                make('sleep', 'sleep_hours', 'Tidur (jam)', '#2a78d6', 'bar', { beginAtZero: true });
                make('stress', 'stress', 'Stres (1–5)', '#eb6834', 'line', { min: 1, max: 5, ticks: { stepSize: 1 } });
                make('steps', 'steps', 'Langkah', '#1baf7a', 'bar', { beginAtZero: true, ticks: { callback: v => v >= 1000 ? (v / 1000) + 'rb' : v } });
                make('heart', 'heart_rate', 'Detak jantung (bpm)', '#e34948', 'line', { grace: '15%' });
            },
        };
    }

    function assistant(initial, url) {
        return {
            messages: initial,
            input: '',
            busy: false,
            init() { this.scroll(); },
            scroll() { this.$nextTick(() => { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; }); },
            headers() {
                return {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                };
            },
            async send(text) {
                const message = (text ?? this.input).trim();
                if (!message || this.busy) return;
                this.busy = true;
                this.input = '';
                this.messages.push({ role: 'user', content: message });
                this.scroll();
                let reply = 'Pesan belum terkirim. Periksa koneksimu lalu coba lagi.';
                try {
                    const res = await fetch(url, { method: 'POST', headers: this.headers(), body: JSON.stringify({ message }) });
                    if (res.ok) reply = (await res.json()).reply;
                    else if (res.status === 429) reply = 'Terlalu banyak pesan. Tunggu sekitar 1 menit.';
                    else if (res.status === 419 || res.status === 401) reply = 'Sesi berakhir. Muat ulang halaman.';
                    else if (res.status === 422) reply = 'Pesan tidak valid (maksimal 500 karakter).';
                } catch (e) { /* jaringan putus: pakai pesan bawaan */ }
                this.messages.push({ role: 'assistant', content: reply });
                this.busy = false;
                this.scroll();
            },
            async clear() {
                if (this.busy || !confirm('Hapus riwayat chat?')) return;
                const res = await fetch(url, { method: 'DELETE', headers: this.headers() });
                if (res.ok) this.messages = [];
            },
        };
    }
</script>
@endpush

@section('content')
@php
    $zoneStyles = [
        'emerald' => 'border-emerald-300 bg-emerald-50 text-emerald-900',
        'amber' => 'border-amber-300 bg-amber-50 text-amber-900',
        'rose' => 'border-rose-300 bg-rose-50 text-rose-900',
        'slate' => 'border-slate-300 bg-slate-100 text-slate-700',
    ];
    $zoneIcons = ['optimal' => '✅', 'fatigue' => '⚠️', 'burnout' => '🚨', 'no_data' => 'ℹ️'];
    $zone = $summary['zone'];
    $fmt = fn ($v, $d = 0) => $v === null ? '–' : number_format($v, $d, ',', '.');
@endphp

@foreach ($redFlags as $flag)
    <div class="mb-3 rounded-2xl border-2 border-rose-500 bg-rose-50 p-4 text-rose-900" role="alert">
        <p class="font-bold">🚨 {{ $flag['title'] }}</p>
        <p class="mt-1 text-sm">{{ $flag['message'] }}</p>
    </div>
@endforeach

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold">Halo, {{ $user->name }}</h1>
        <p class="text-sm text-slate-500">Ringkasan 7 hari terakhir · {{ $summary['checkin_count'] }} check-in</p>
    </div>
    <a class="btn btn-primary" href="{{ route('checkin.create') }}">{{ $todayCheckin ? 'Edit check-in hari ini' : '+ Check-in hari ini' }}</a>
</div>

<section class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card">
        <p class="text-xs text-slate-500">Rata-rata skor</p>
        <p class="mt-1 text-3xl font-bold">{{ $fmt($summary['avg_score']) }}<span class="text-sm font-normal text-slate-400"> /100</span></p>
    </div>
    <div class="card">
        <p class="text-xs text-slate-500">Rata-rata tidur</p>
        <p class="mt-1 text-3xl font-bold">{{ $fmt($summary['avg_sleep'], 1) }}<span class="text-sm font-normal text-slate-400"> jam</span></p>
        <p class="text-xs text-slate-400">Target {{ $fmt($profile->target_sleep_hours, 1) }} jam</p>
    </div>
    <div class="card">
        <p class="text-xs text-slate-500">Rata-rata langkah</p>
        <p class="mt-1 text-3xl font-bold">{{ $fmt($summary['avg_steps']) }}</p>
        <p class="text-xs text-slate-400">Target {{ $fmt($profile->target_steps) }} · tren {{ $summary['steps_trend'] }}</p>
    </div>
    <div class="card {{ $zoneStyles[$zone['color']] }}">
        <p class="text-xs">Zona risiko</p>
        <p class="mt-1 font-bold leading-tight">{{ $zoneIcons[$zone['key']] }} {{ $zone['label'] }}</p>
        <p class="mt-1 text-xs">{{ $zone['advice'] }}</p>
    </div>
</section>

@if ($summary['top_symptoms'])
    <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
        <span class="text-slate-500">Keluhan tersering:</span>
        @foreach (array_slice($summary['top_symptoms'], 0, 4, true) as $label => $count)
            <span class="rounded-full border border-slate-200 bg-white px-3 py-1">{{ $label }} · {{ $count }}×</span>
        @endforeach
    </div>
@endif

<div x-data="healthCharts({{ Illuminate\Support\Js::from($series) }})" class="mt-5">
    <div class="flex items-center justify-between">
        <h2 class="font-semibold">Grafik tren</h2>
        <div class="flex gap-1" role="group" aria-label="Rentang grafik">
            @foreach ([7, 14] as $n)
                <button type="button" class="btn btn-ghost px-3 text-sm" x-on:click="setDays({{ $n }})"
                        x-bind:class="days === {{ $n }} && '!border-teal-700 !bg-teal-700 !text-white'"
                        x-bind:aria-pressed="days === {{ $n }}">{{ $n }} hari</button>
            @endforeach
        </div>
    </div>
    <p x-show="failed" x-cloak class="mt-2 text-sm text-rose-700">Grafik gagal dimuat (CDN tidak terjangkau). Lihat tabel data di bawah.</p>

    <div class="mt-3 grid gap-4 lg:grid-cols-2">
        <section class="card min-w-0 lg:col-span-2">
            <h3 class="text-sm font-semibold">Skor kebugaran harian (0–100)</h3>
            <div class="relative mt-2 h-52"><canvas x-ref="score" role="img" aria-label="Grafik skor kebugaran harian"></canvas></div>
        </section>
        <section class="card min-w-0">
            <h3 class="text-sm font-semibold">Durasi tidur vs tingkat stres</h3>
            <p class="mt-2 text-xs text-slate-500">Durasi tidur (jam)</p>
            <div class="relative h-40"><canvas x-ref="sleep" role="img" aria-label="Grafik durasi tidur"></canvas></div>
            <p class="mt-3 text-xs text-slate-500">Tingkat stres (1–5)</p>
            <div class="relative h-32"><canvas x-ref="stress" role="img" aria-label="Grafik tingkat stres"></canvas></div>
        </section>
        <section class="card min-w-0">
            <h3 class="text-sm font-semibold">Langkah harian & detak jantung</h3>
            <p class="mt-2 text-xs text-slate-500">Langkah</p>
            <div class="relative h-40"><canvas x-ref="steps" role="img" aria-label="Grafik langkah harian"></canvas></div>
            <p class="mt-3 text-xs text-slate-500">Rata-rata detak jantung (bpm)</p>
            <div class="relative h-32"><canvas x-ref="heart" role="img" aria-label="Grafik detak jantung"></canvas></div>
        </section>
    </div>

    <details class="card mt-4">
        <summary class="cursor-pointer text-sm font-semibold">Lihat tabel data 14 hari</summary>
        <div class="mt-2 overflow-x-auto">
            <table class="w-full min-w-[30rem] text-sm tabular-nums">
                <thead class="text-left text-slate-500">
                    <tr><th class="py-2">Tanggal</th><th>Skor</th><th>Tidur</th><th>Stres</th><th>Langkah</th><th>Detak</th></tr>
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

<a class="btn btn-ghost mt-4 w-full" href="{{ route('report') }}">📄 Cetak / Ekspor Laporan Konsultasi</a>
@endsection
