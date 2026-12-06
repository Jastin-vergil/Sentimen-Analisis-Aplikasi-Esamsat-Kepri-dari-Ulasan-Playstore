@extends('layouts.sidebar')
@section('title', 'Analisis Data')
@section('content')
    <section class="max-w-3xl rounded-lg bg-[#6f8fb3] p-5 text-white">
        <h1 class="text-xl font-bold">Analisis Data</h1>

        <label for="text" class="mt-1 block text-[11px]">Masukkan Ulasan</label>
        <textarea id="text" rows="7" maxlength="2000"
            placeholder="Tulis, tempel, atau rekam ulasan di sini..."
            class="mt-1 w-full rounded bg-[#dceaf9] p-3 text-xs text-slate-900 placeholder:text-slate-500 focus:outline-2 focus:outline-[#3b4a5a]"></textarea>

        {{-- Input suara (Speech-to-Text) --}}
        <div class="mt-2 flex items-center gap-3">
            <button id="mic" type="button" aria-pressed="false"
                class="rounded bg-[#8fb8e8] px-4 py-2 text-[11px] text-slate-900 hover:brightness-110 disabled:opacity-60">Rekam suara</button>
            <span id="micStatus" class="text-[11px]" role="status"></span>
        </div>

        <label for="model" class="mt-3 block text-[11px]">Model Klasifikasi</label>
        <div class="mt-1 flex items-center gap-3">
            <select id="model" class="flex-1 rounded bg-white px-3 py-2 text-xs text-slate-900">
                @foreach ($models as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <button id="go" type="button" class="rounded bg-[#8fb8e8] px-4 py-2 text-[11px] text-slate-900 hover:brightness-110 disabled:opacity-60">Analisis</button>
            <button id="csv" type="button" class="rounded bg-[#8fb8e8] px-4 py-2 text-[11px] text-slate-900 hover:brightness-110 disabled:opacity-60">Unggah CSV</button>
            <input id="file" type="file" accept=".csv,text/csv" class="hidden">
        </div>

        <div id="out" class="mt-4" aria-live="polite"></div>
    </section>
@endsection

@push('scripts')
    <script>
        const $ = id => document.getElementById(id);
        const token = document.querySelector('meta[name=csrf-token]').content;
        const color = { positif: '#3ddc3d', netral: '#b0b0b0', negatif: '#e03b3b' };
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        const box = html => $('out').innerHTML = `<div class="rounded-lg bg-[#dceaf9] p-4 text-slate-900">${html}</div>`;
        const center = (icon, title, msg = '') => box(`<div class="py-3 text-center"><div class="mx-auto mb-2 grid h-10 w-10 place-items-center rounded-full border-2 border-slate-700 text-xl font-bold">${icon}</div><p class="font-semibold text-sm">${title}</p><p class="text-xs">${msg}</p></div>`);
        const loading = msg => box(`<div class="py-3 text-center text-sm" role="status"><div class="mx-auto mb-2 h-8 w-8 animate-spin rounded-full border-4 border-slate-400 border-t-slate-800"></div>${msg}</div>`);
        const post = (url, body, json = true) => fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', ...(json ? { 'Content-Type': 'application/json' } : {}) },
            body: json ? JSON.stringify(body) : body
        });
        const busy = b => { $('go').disabled = $('csv').disabled = b; $('mic').disabled = b || !SR; };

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
                $('mic').textContent = on ? 'Berhenti' : 'Rekam suara';
                $('mic').setAttribute('aria-pressed', on);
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

        // ===== Analisis teks =====
        $('go').onclick = async () => {
            const text = $('text').value.trim();
            if (text.length < 5) return center('!', 'Terjadi kesalahan', 'Tulis minimal 5 karakter ulasan.');
            busy(true); loading('Sedang memuat data...');
            try {
                const r = await post('{{ route('analysis.store') }}', { text, model: $('model').value });
                if (!r.ok) throw 0;
                const { id } = await r.json();
                for (let i = 0; i < 40; i++) {
                    await new Promise(s => setTimeout(s, 1500));
                    const s = await (await fetch(`/analisis/${id}/status`, { headers: { Accept: 'application/json' } })).json();
                    if (s.status === 'done') {
                        const lbl = (s.label || '').toLowerCase();
                        const bg = color[lbl] || '#8fb8e8';
                        const rawConf = s.confidence === null || s.confidence === undefined ? null : Number(s.confidence);
                        const pct = rawConf === null || Number.isNaN(rawConf)
                            ? null
                            : Math.max(0, Math.min(100, rawConf <= 1 ? rawConf * 100 : rawConf));

                        const confHtml = pct !== null
                            ? `<div class="text-xs">Keyakinan model: ${pct.toFixed(1)}%</div>
                               <div class="h-2 overflow-hidden rounded bg-black/20"><div class="h-2" style="width:${pct}%;background:${bg}"></div></div>`
                            : `<div class="text-xs">Keyakinan model: Tidak tersedia</div>`;

                        box(`<div class="space-y-2 text-sm">
                            <div>Hasil: <span class="rounded-full px-3 py-0.5 text-xs font-semibold uppercase" style="background:${bg}">${lbl || '-'}</span></div>
                            ${confHtml}
                        </div>`);
                        return;
                    }
                    if (s.status === 'failed') throw 0;
                }
                center('!', 'Terjadi kesalahan', 'Layanan analisis belum merespons. Pastikan worker Python berjalan.');
            } catch (e) {
                center('!', 'Terjadi kesalahan', 'Data tidak dapat diproses. Periksa koneksi atau worker Python, lalu coba lagi.');
            } finally { busy(false); }
        };

        // ===== Unggah CSV =====
        $('csv').onclick = () => $('file').click();
        $('file').onchange = async () => {
            const f = $('file').files[0]; if (!f) return;
            const fd = new FormData(); fd.append('file', f); fd.append('model', $('model').value);
            busy(true); loading('Mengunggah CSV...');
            try {
                const r = await post('{{ route('analysis.csv') }}', fd, false);
                const d = await r.json();
                if (!r.ok) return center('!', 'Terjadi kesalahan', d.message || 'File CSV tidak valid (maks. 2 MB).');
                box(`<p class="text-sm font-semibold">${d.count} ulasan diunggah.</p><p class="text-xs">Sedang diproses worker. Lihat hasilnya di menu <a class="underline" href="{{ route('reviews') }}">Ulasan</a> dan Dashboard.</p>`);
            } catch (e) {
                center('!', 'Terjadi kesalahan', 'Unggahan gagal. Coba lagi.');
            } finally { busy(false); $('file').value = ''; }
        };
    </script>
@endpush
