@php
    $initialMessages = $chatMessages->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])->all();
@endphp
<section class="card mt-4" x-data="assistant({{ Illuminate\Support\Js::from($initialMessages) }}, {{ Illuminate\Support\Js::from(route('assistant.send')) }})">
    <div class="flex items-center justify-between gap-2">
        <div>
            <h2 class="font-semibold">🤖 Asisten Kesehatan</h2>
            <p class="text-xs text-slate-500">Membaca data 7 hari terakhirmu. Bukan dokter, tidak mendiagnosis atau meresepkan obat.</p>
        </div>
        <button type="button" class="text-xs text-slate-500 underline" x-on:click="clear()" x-show="messages.length" x-cloak>Hapus riwayat</button>
    </div>

    <div x-ref="log" class="mt-3 max-h-96 min-h-[8rem] space-y-2 overflow-y-auto rounded-xl bg-slate-50 p-3" aria-live="polite">
        <p x-show="!messages.length" class="text-sm text-slate-500">Tanyakan soal tidur, stres, atau cara mengatur energi saat banyak tugas.</p>
        <template x-for="(m, i) in messages" x-bind:key="i">
            <div class="flex" x-bind:class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                <div class="max-w-[85%] whitespace-pre-line break-words rounded-2xl px-3 py-2 text-sm"
                     x-bind:class="m.role === 'user' ? 'bg-teal-700 text-white' : 'border border-slate-200 bg-white'"
                     x-text="m.content"></div>
            </div>
        </template>
        <p x-show="busy" x-cloak class="text-sm text-slate-500">Sedang menyusun jawaban…</p>
    </div>

    <div class="mt-2 flex flex-wrap gap-2">
        @foreach (['Bagaimana tidurku minggu ini?', 'Tips mengelola stres tugas', 'Cara menambah langkah harian'] as $prompt)
            <button type="button" class="rounded-full border border-slate-300 px-3 py-1.5 text-xs" x-on:click="send({{ Illuminate\Support\Js::from($prompt) }})" x-bind:disabled="busy">{{ $prompt }}</button>
        @endforeach
    </div>

    <form class="mt-2 flex gap-2" x-on:submit.prevent="send()">
        <input class="field min-w-0 flex-1" x-model="input" maxlength="500" placeholder="Tulis pesan…" aria-label="Pesan untuk asisten">
        <button class="btn btn-primary" x-bind:disabled="busy || !input.trim()">Kirim</button>
    </form>
</section>
