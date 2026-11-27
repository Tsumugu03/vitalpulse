@php
    $initialMessages = $chatMessages->map(fn ($m) => [
        'role' => $m->role,
        'content' => $m->content,
        'html' => $m->role === 'assistant' ? \App\Models\ChatMessage::renderMarkdown($m->content) : null,
    ])->all();

    $quickPrompts = [
        'Evaluasi data kesehatanku minggu ini',
        'Tips atasi begadang tugas',
        'Kenapa detak jantungku tinggi?',
        'Saran pola makan anak kos',
    ];
@endphp

@push('scripts')
<style>
    .md > * + * { margin-top: .5rem; }
    .md ul { list-style: disc; padding-left: 1.1rem; }
    .md ol { list-style: decimal; padding-left: 1.25rem; }
    .md li + li { margin-top: .25rem; }
    .md strong { font-weight: 700; }
    .md h3, .md h4 { font-weight: 700; }
    .md pre { white-space: pre-wrap; }
</style>
<script>
    function assistant(initial, url) {
        return {
            messages: initial,
            input: '',
            busy: false,
            init() { this.scrollToEnd(); },
            scrollToEnd() { this.$nextTick(() => { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; }); },
            // Setelah jawaban datang, tampilkan dari awal jawaban, bukan dari ujungnya.
            scrollToLast() {
                this.$nextTick(() => {
                    const rows = this.$refs.log.querySelectorAll('[data-row]');
                    const last = rows[rows.length - 1];
                    if (last) this.$refs.log.scrollTop = last.offsetTop - 8;
                });
            },
            headers() {
                return {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                };
            },
            escape(text) {
                const el = document.createElement('div');
                el.textContent = text;
                return el.innerHTML;
            },
            async send(text) {
                const message = (text ?? this.input).trim();
                if (!message || this.busy) return;
                this.busy = true;
                if (text === undefined) this.input = '';
                this.messages.push({ role: 'user', content: message });
                this.scrollToEnd();

                let reply = { html: null, content: 'Pesan belum terkirim. Periksa koneksimu lalu coba lagi.' };
                try {
                    const res = await fetch(url, { method: 'POST', headers: this.headers(), body: JSON.stringify({ message }) });
                    if (res.ok) {
                        const data = await res.json();
                        reply = { html: data.html, content: data.reply };
                    } else if (res.status === 429) reply.content = 'Terlalu banyak pesan. Tunggu sekitar 1 menit ya.';
                    else if (res.status === 419 || res.status === 401) reply.content = 'Sesi berakhir. Muat ulang halaman.';
                    else if (res.status === 422) reply.content = 'Pesan tidak valid (maksimal 500 karakter).';
                } catch (e) { /* jaringan putus: pakai pesan bawaan */ }

                // html berasal dari server yang sudah disaring; teks lain di-escape.
                this.messages.push({ role: 'assistant', content: reply.content, html: reply.html ?? this.escape(reply.content) });
                this.busy = false;
                this.scrollToLast();
            },
            async reset() {
                if (this.busy || !this.messages.length) return;
                if (!confirm('Mulai percakapan baru? Riwayat chat ini akan dihapus.')) return;
                this.busy = true;
                try {
                    const res = await fetch(url, { method: 'DELETE', headers: this.headers() });
                    if (res.ok) this.messages = [];
                    else alert('Gagal mereset chat. Muat ulang halaman lalu coba lagi.');
                } catch (e) {
                    alert('Gagal mereset chat. Periksa koneksimu.');
                }
                this.busy = false;
            },
        };
    }
</script>
@endpush

<section class="card mt-4" x-data="assistant({{ Illuminate\Support\Js::from($initialMessages) }}, {{ Illuminate\Support\Js::from(route('assistant.send')) }})">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div class="min-w-0">
            <h2 class="font-semibold">🤖 VitalPulse Coach</h2>
            <p class="text-xs text-slate-500">Menjawab berdasarkan data 7 hari terakhirmu. Bukan dokter.</p>
        </div>
        <button type="button" class="btn btn-ghost text-xs" x-on:click="reset()" x-bind:disabled="busy || !messages.length">
            ✨ Percakapan Baru (Reset Chat)
        </button>
    </div>

    <div x-ref="log" class="relative mt-3 max-h-[28rem] min-h-[10rem] space-y-2 overflow-y-auto rounded-xl bg-slate-50 p-3" aria-live="polite">
        <p x-show="!messages.length" class="text-sm text-slate-500">Hai! Mau ngobrol soal tidur, stres kuliah, makan, olahraga, atau angka di gelangmu?</p>
        <template x-for="(m, i) in messages" x-bind:key="i">
            <div data-row class="flex" x-bind:class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                <template x-if="m.role === 'user'">
                    <div class="max-w-[85%] whitespace-pre-line break-words rounded-2xl bg-teal-700 px-3 py-2 text-sm text-white" x-text="m.content"></div>
                </template>
                <template x-if="m.role !== 'user'">
                    <div class="md max-w-[92%] break-words rounded-2xl border border-slate-200 bg-white px-3 py-2 text-sm" x-html="m.html"></div>
                </template>
            </div>
        </template>
        <p x-show="busy" x-cloak class="animate-pulse text-sm text-slate-500">Sedang mengetik…</p>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-2">
        @foreach ($quickPrompts as $prompt)
            <button type="button" class="rounded-xl border border-teal-200 bg-teal-50 px-3 py-2 text-left text-xs font-medium text-teal-900 hover:bg-teal-100 disabled:opacity-50"
                    x-on:click="send({{ Illuminate\Support\Js::from($prompt) }})" x-bind:disabled="busy">{{ $prompt }}</button>
        @endforeach
    </div>

    <form class="mt-2 flex gap-2" x-on:submit.prevent="send()">
        <input class="field min-w-0 flex-1" x-model="input" maxlength="500" placeholder="Tulis pertanyaanmu…" aria-label="Pesan untuk asisten">
        <button class="btn btn-primary" x-bind:disabled="busy || !input.trim()">Kirim</button>
    </form>
    <p class="mt-2 text-[11px] text-slate-400">Ringkasan angka kesehatanmu dan isi chat dikirim ke layanan AI Groq (bila diaktifkan). Untuk keadaan darurat hubungi 119.</p>
</section>
