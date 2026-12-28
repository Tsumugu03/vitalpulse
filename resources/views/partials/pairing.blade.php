@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    function pairingQr(payload, open) {
        return {
            show: false,
            drawn: false,
            failed: false,
            init() { if (open) this.toggle(); },
            toggle() {
                this.show = !this.show;
                if (!this.show || this.drawn) return;
                if (typeof QRCode === 'undefined') { this.failed = true; return; }
                new QRCode(this.$refs.qr, {
                    text: JSON.stringify(payload),
                    width: 224,
                    height: 224,
                    correctLevel: QRCode.CorrectLevel.M,
                });
                this.$refs.qr.removeAttribute('title'); // library menaruh isi QR (token) di tooltip
                this.drawn = true;
            },
        };
    }
</script>
@endpush

<section class="card mt-4">
    <h2 class="flex items-center gap-2 font-semibold"><x-icon name="phone" class="h-5 w-5 text-emerald-700" /> Hubungkan VitalPulse Sync</h2>

    @if (! $serverUrl)
        <p class="mt-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
            QR belum bisa dibuat karena web dibuka lewat <b>localhost</b>, yang tidak terjangkau dari ponsel.
            Jalankan <code>php artisan serve --host=0.0.0.0</code> lalu buka lewat IP komputer
            (mis. <code>http://192.168.1.10:8000</code>), atau isi <code>VITALPULSE_MOBILE_URL</code> di <code>.env</code>.
        </p>
    @else
        <p class="mt-1 text-sm text-slate-500">Di aplikasi, tekan <b>Scan QR Code</b>. Server: <code class="break-all">{{ $serverUrl }}</code></p>
        <p class="mt-1 text-sm text-rose-700">Jangan bagikan atau foto QR ini: siapa pun yang memindainya bisa mengirim data ke akunmu.</p>

        @if ($pairing)
            <div x-data="pairingQr({{ Illuminate\Support\Js::from($pairing) }}, {{ session('showQr') ? 'true' : 'false' }})">
                <button type="button" class="btn btn-primary mt-3 w-full sm:w-auto" x-on:click="toggle()"
                        x-bind:aria-expanded="show" x-text="show ? 'Sembunyikan QR' : 'Tampilkan QR'">Tampilkan QR</button>
                <div x-show="show" x-cloak class="mt-3 flex flex-col items-center">
                    <div x-ref="qr" class="rounded-lg border border-slate-200 bg-white p-4" role="img" aria-label="QR pairing"></div>
                    <p x-show="failed" class="mt-2 text-sm text-rose-700">Library QR gagal dimuat. Periksa koneksi internet.</p>
                </div>
            </div>
        @else
            <p class="mt-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">Token lama tidak bisa ditampilkan. Tekan <b>Regenerate QR</b> untuk membuat yang baru.</p>
        @endif

        <form method="POST" action="{{ route('pairing.regenerate') }}" class="mt-2"
              onsubmit="return confirm('Buat QR baru? Ponsel yang sudah terhubung harus scan ulang.')">
            @csrf
            <button class="btn btn-ghost w-full sm:w-auto"><x-icon name="rotate" /> Regenerate QR</button>
        </form>
    @endif

    <div class="mt-4 border-t border-slate-200 pt-4">
        <a class="btn btn-primary w-full text-center sm:w-auto" href="{{ config('services.vitalpulse.apk_url') }}"
           target="_blank" rel="noopener noreferrer"><x-icon name="download" /> Download Aplikasi VitalPulse Sync (.apk)</a>
        <p class="mt-2 text-xs text-slate-500">
            Khusus Android. Setelah diunduh, buka file APK. Bila diminta, aktifkan <b>Izinkan dari sumber ini</b>
            (<i>Unknown Sources / Install unknown apps</i>) untuk browser atau aplikasi Drive yang kamu pakai,
            lalu matikan lagi setelah terpasang.
        </p>
    </div>
</section>
