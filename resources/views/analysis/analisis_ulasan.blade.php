@extends('layouts.sidebar')
@section('title', 'Analisis Data')
@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-[#14233b]">Prediksi Sentimen Ulasan</h1>
    </div>

    <div class="grid gap-5 lg:grid-cols-5">
        {{-- Kolom kiri: input --}}
        <div class="space-y-5 lg:col-span-3">

            {{-- Model --}}
            <section class="rounded-2xl bg-[#6f8fb3] p-5 text-white shadow-sm">
                <label for="model" class="mb-2 block text-sm font-semibold">Model Klasifikasi</label>
                <select id="model"
                    class="w-full rounded-xl bg-white px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b]">
                    @foreach ($models as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </section>

            {{-- Analisis teks --}}
            <section class="rounded-2xl bg-[#6f8fb3] p-5 text-white shadow-sm">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Analisis Teks</h2>
                    <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-medium">Hasil tidak disimpan</span>
                </div>

                <label for="text" class="mb-1 block text-sm">Masukkan Ulasan</label>
                <textarea id="text" rows="7" maxlength="2000"
                    placeholder="Tulis, tempel, atau rekam ulasan di sini..."
                    class="w-full resize-y rounded-xl bg-[#dceaf9] p-4 text-sm leading-relaxed text-slate-900 placeholder:text-slate-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b]"></textarea>
                <div class="mt-1 text-right text-xs text-white/80"><span id="count">0</span> / 2000</div>

                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <button id="mic" type="button" aria-pressed="false"
                        class="inline-flex items-center gap-2 rounded-full bg-[#dceaf9] px-5 py-2.5 text-sm font-semibold text-[#14233b] transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white disabled:cursor-not-allowed disabled:opacity-60">
                        <svg id="micIcon" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 14a3 3 0 003-3V5a3 3 0 10-6 0v6a3 3 0 003 3zm5-3a5 5 0 01-10 0H5a7 7 0 006 6.9V21h2v-3.1A7 7 0 0019 11h-2z" />
                        </svg>
                        <span id="micLabel">Rekam suara</span>
                    </button>
                    <span id="micStatus" class="text-sm text-white/90" role="status"></span>

                    <button id="go" type="button"
                        class="ml-auto inline-flex items-center gap-2 rounded-full bg-[#14233b] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#14233b]/30 transition hover:bg-[#1d3557] focus:outline-none focus-visible:ring-2 focus-visible:ring-white disabled:cursor-not-allowed disabled:opacity-60">
                        Analisis
                    </button>
                </div>
            </section>

            {{-- CSV --}}
            <section class="rounded-2xl bg-[#8fb8e8] p-5 text-[#14233b] shadow-sm">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Unggah CSV</h2>
                </div>
                <button id="csv" type="button"
                    class="inline-flex items-center gap-2 rounded-full bg-[#14233b] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#14233b]/20 transition hover:bg-[#1d3557] focus:outline-none focus-visible:ring-2 focus-visible:ring-white disabled:cursor-not-allowed disabled:opacity-60">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 3l5 5h-3v6h-4V8H7l5-5zM5 18h14v2H5v-2z" />
                    </svg>
                    Pilih file CSV
                </button>
                <span class="ml-2 text-xs">Maks. 2 MB</span>
                <input id="file" type="file" accept=".csv,text/csv" class="hidden">
            </section>
        </div>

        {{-- Kolom kanan: hasil --}}
        <section class="rounded-2xl bg-[#dceaf9] p-5 shadow-sm lg:col-span-2 lg:self-start">
            <h2 class="mb-3 text-lg font-semibold text-[#14233b]">Hasil</h2>
            <div id="out" aria-live="polite">
                <div class="rounded-xl border-2 border-dashed border-[#8fb8e8] px-4 py-12 text-center text-sm text-[#14233b]/70">
                    Hasil analisis akan muncul di sini.
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const $ = id => document.getElementById(id);
        const token = document.querySelector('meta[name=csrf-token]').content;
        const color = { positif: '#3ddc3d', netral: '#b0b0b0', negatif: '#e03b3b' };
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;

        const box = html => $('out').innerHTML = `<div class="rounded-xl bg-white p-5 text-[#14233b] shadow-sm">${html}</div>`;
        const center = (icon, title, msg = '') => box(`
            <div class="py-3 text-center">
                <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-full bg-[#e03b3b]/15 text-xl font-bold text-[#e03b3b]">${icon}</div>
                <p class="text-base font-semibold">${title}</p>
                <p class="mt-1 text-sm">${msg}</p>
            </div>`);
        const loading = msg => box(`
            <div class="py-3 text-center text-sm" role="status">
                <div class="mx-auto mb-3 h-10 w-10 animate-spin rounded-full border-4 border-[#dceaf9] border-t-[#14233b]"></div>${msg}
            </div>`);
        const post = (url, body, json = true) => fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', ...(json ? { 'Content-Type': 'application/json' } : {}) },
            body: json ? JSON.stringify(body) : body
        });
        const busy = b => { $('go').disabled = $('csv').disabled = b; $('mic').disabled = b || !SR; };

        // Penghitung karakter
        $('text').addEventListener('input', () => $('count').textContent = $('text').value.length);

        // ===== Input suara (Speech-to-Text) =====
        if (!SR) {
            $('mic').disabled = true;
            $('micStatus').textContent = 'Browser belum mendukung rekam suara. Gunakan Chrome atau Edge.';
        } else {
            const rec = new SR();
            rec.lang = 'id-ID';
            rec.continuous = true;
            rec.interimResults = true;

            const pesan = {
                'not-allowed': 'Izin mikrofon ditolak. Izinkan mikrofon di browser, lalu coba lagi.',
                'audio-capture': 'Mikrofon tidak ditemukan.',
                'network': 'Rekam suara membutuhkan koneksi internet.'
            };
            let aktif = false, dasar = '', galat = false;

            const setMic = on => {
                aktif = on;
                $('micLabel').textContent = on ? 'Berhenti' : 'Rekam suara';
                $('mic').setAttribute('aria-pressed', on);
                $('mic').classList.toggle('!bg-[#e03b3b]', on);
                $('mic').classList.toggle('!text-white', on);
                $('micIcon').classList.toggle('animate-pulse', on);
                $('go').disabled = $('csv').disabled = on;
            };

            $('mic').onclick = () => {
                if (aktif) { rec.stop(); return; }
                const lama = $('text').value.trim();
                dasar = lama ? lama + ' ' : '';
                try { rec.start(); } catch (e) {}
            };
            rec.onstart = () => { galat = false; setMic(true); $('micStatus').textContent = 'Mendengarkan...'; };
            rec.onresult = e => {
                let t = '';
                for (let i = 0; i < e.results.length; i++) t += e.results[i][0].transcript;
                $('text').value = (dasar + t).slice(0, 2000);
                $('count').textContent = $('text').value.length;
            };
            rec.onerror = e => {
                if (e.error === 'no-speech' || e.error === 'aborted') return;
                galat = true;
                $('micStatus').textContent = pesan[e.error] || 'Terjadi kesalahan: ' + e.error;
            };
            rec.onend = () => {
                setMic(false);
                if (!galat) $('micStatus').textContent = 'Periksa hasilnya, edit bila perlu, lalu klik Analisis.';
            };
        }

        // ===== Analisis teks (tidak disimpan) =====
        $('go').onclick = async () => {
            const text = $('text').value.trim();
            if (text.length < 5) return center('!', 'Terjadi kesalahan', 'Tulis minimal 5 karakter ulasan.');
            busy(true); loading('Sedang menganalisis ulasan...');
            try {
                const r = await post('{{ route('analysis.store') }}', { text, model: $('model').value });
                const s = await r.json();
                if (!r.ok) {
                    return center('!', 'Terjadi kesalahan', s.message || 'Data tidak dapat diproses.');
                }

                const lbl = String(s.label || '').toLowerCase();
                const bg = color[lbl] || '#8fb8e8';
                const rawConf = s.confidence === null || s.confidence === undefined ? null : Number(s.confidence);
                const pct = rawConf === null || Number.isNaN(rawConf)
                    ? null
                    : Math.max(0, Math.min(100, rawConf <= 1 ? rawConf * 100 : rawConf));

                const confHtml = pct !== null
                    ? `<div class="mb-1 flex justify-between text-sm"><span>Keyakinan model</span><span class="font-semibold">${pct.toFixed(1)}%</span></div>
                       <div class="h-3 overflow-hidden rounded-full bg-[#dceaf9]"><div class="h-3 rounded-full transition-all" style="width:${pct}%;background:${bg}"></div></div>`
                    : `<div class="text-sm">Keyakinan model: Tidak tersedia</div>`;

                box(`
                    <div class="text-sm text-[#14233b]/70">Sentimen ulasan</div>
                    <div class="mt-2 mb-5">
                        <span class="inline-block rounded-full px-5 py-2 text-lg font-bold uppercase tracking-wide text-[#14233b]" style="background:${bg}">${lbl || '-'}</span>
                    </div>
                    ${confHtml}
                    <p class="mt-4 text-xs text-[#14233b]/60">Hasil ini tidak disimpan ke database.</p>`);
            } catch (e) {
                console.error(e);
                center('!', 'Terjadi kesalahan', 'Koneksi ke server terputus. Pastikan server Laravel dan API Python (port 5001) berjalan.');
            } finally { busy(false); }
        };

        // ===== Unggah CSV (disimpan) =====
        $('csv').onclick = () => $('file').click();
        $('file').onchange = async () => {
            const f = $('file').files[0]; if (!f) return;
            const fd = new FormData(); fd.append('file', f); fd.append('model', $('model').value);
            busy(true); loading('Mengunggah CSV...');
            try {
                const r = await post('{{ route('analysis.csv') }}', fd, false);
                const d = await r.json();
                if (!r.ok) return center('!', 'Terjadi kesalahan', d.message || 'File CSV tidak valid (maks. 2 MB).');
                box(`
                    <div class="mb-3 grid h-12 w-12 place-items-center rounded-full bg-[#3ddc3d]/20 text-xl font-bold text-[#14233b]">✓</div>
                    <p class="text-base font-semibold">${d.count} ulasan diunggah.</p>
                    <p class="mt-1 text-sm">Sedang diproses worker. Lihat hasilnya di menu <a class="font-semibold underline" href="{{ route('reviews') }}">Ulasan</a> dan Dashboard.</p>`);
            } catch (e) {
                center('!', 'Terjadi kesalahan', 'Unggahan gagal. Coba lagi.');
            } finally { busy(false); $('file').value = ''; }
        };
    </script>
@endpush
