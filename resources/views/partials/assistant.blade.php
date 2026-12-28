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
    .md > * + * { margin-top: .75rem; }
    .md ul { list-style: disc; padding-left: 1.1rem; }
    .md li::marker { color: #64748B; }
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

<section class="card mt-8" x-data="assistant({{ Illuminate\Support\Js::from($initialMessages) }}, {{ Illuminate\Support\Js::from(route('assistant.send')) }})">
    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-200 pb-3">
        <div class="min-w-0">
            <h2 class="flex items-center gap-2 text-lg font-bold"><x-icon name="message" class="h-5 w-5 text-emerald-700" /> VitalPulse Coach</h2>
            <p class="mt-0.5 text-xs text-slate-500">Berdasarkan data 7 harimu. Bukan dokter.</p>
        </div>
        <button type="button" class="btn btn-ghost !min-h-9 !px-3 !py-1.5 text-xs" x-on:click="reset()" x-bind:disabled="busy || !messages.length">
            <x-icon name="rotate" class="h-3.5 w-3.5" /> Reset
        </button>
    </div>

    <div x-ref="log" class="relative mt-4 max-h-[28rem] min-h-[8rem] space-y-5 overflow-y-auto pr-1" aria-live="polite">
        <p x-show="!messages.length" class="text-sm text-slate-500">Tanyakan soal tidur, stres, makan, atau angka di gelangmu.</p>
        <template x-for="(m, i) in messages" x-bind:key="i">
            <div data-row x-bind:class="m.role === 'user' ? 'flex justify-end' : ''">
                <template x-if="m.role === 'user'">
                    <div class="max-w-[85%] whitespace-pre-line break-words rounded-lg bg-slate-900 px-3.5 py-2.5 text-sm leading-6 text-white" x-text="m.content"></div>
                </template>
                <template x-if="m.role !== 'user'">
                    <div>
                        <p class="eyebrow mb-1">Coach</p>
                        <div class="md break-words text-[15px] leading-7 text-slate-800" x-html="m.html"></div>
                    </div>
                </template>
            </div>
        </template>
        <p x-show="busy" x-cloak class="eyebrow animate-pulse">Menulis…</p>
    </div>

    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-200 pt-4">
        @foreach ($quickPrompts as $prompt)
            <button type="button" class="rounded-full border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-700 hover:border-slate-900 disabled:opacity-50"
                    x-on:click="send({{ Illuminate\Support\Js::from($prompt) }})" x-bind:disabled="busy">{{ $prompt }}</button>
        @endforeach
    </div>

    <form class="mt-3 flex gap-2" x-on:submit.prevent="send()">
        <input class="field min-w-0 flex-1" x-model="input" maxlength="500" placeholder="Tulis pertanyaanmu" aria-label="Pesan untuk asisten">
        <button class="btn btn-primary" x-bind:disabled="busy || !input.trim()" aria-label="Kirim"><x-icon name="send" /><span class="hidden sm:inline">Kirim</span></button>
    </form>
    <p class="mt-3 text-[11px] leading-4 text-slate-400">Ringkasan angka dan isi chat dikirim ke layanan AI Groq bila diaktifkan. Darurat: hubungi 119.</p>
</section>
