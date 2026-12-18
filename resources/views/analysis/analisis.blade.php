@extends('layouts.sidebar')
@section('title', 'Analisis per Fitur')
@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-[#14233b]">Analisis per Fitur</h1>
        <p class="mt-1 text-base text-[#14233b]/70">Lihat sentimen ulasan berdasarkan fitur aplikasi, beserta kata dan contoh ulasan yang paling sering muncul.</p>
        <div id="ringkasan" class="mt-3 flex flex-wrap items-center gap-2 text-sm text-[#14233b]"></div>
    </div>

    <div class="space-y-5">
        {{-- Filter --}}
        <section class="flex flex-wrap items-center gap-3 rounded-2xl bg-[#8fb8e8] p-4 shadow-sm">
            <label for="kategori" class="text-sm font-semibold text-[#14233b]">Fitur</label>
            <select id="kategori"
                class="min-w-56 rounded-xl border-0 bg-white px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b]"></select>

            <span class="ml-auto hidden text-sm font-semibold text-[#14233b] sm:inline">Sentimen</span>
            <div id="sentimen" class="flex rounded-full bg-white/60 p-1" role="group" aria-label="Filter sentimen"></div>
        </section>

        {{-- Grafik --}}
        <section class="rounded-2xl bg-[#8fb8e8] p-5 shadow-sm">
            <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold text-[#14233b]">Sentimen per kategori</h2>
                <div class="flex items-center gap-4 text-sm text-[#14233b]">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#3ddc3d]"></span>Positif</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#b0b0b0]"></span>Netral</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#e03b3b]"></span>Negatif</span>
                </div>
            </div>
            <p class="mb-3 text-sm text-[#14233b]/70">Panjang batang menunjukkan jumlah ulasan. Klik untuk memilih fitur.</p>
            <div id="grafik" class="space-y-1 rounded-xl bg-white/90 p-3"></div>
        </section>

        {{-- Temuan --}}
        <section class="flex gap-4 rounded-2xl bg-[#dceaf9] p-5 shadow-sm">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#14233b] text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M9 21h6v-1H9v1zm3-19a7 7 0 00-4 12.7V17a1 1 0 001 1h6a1 1 0 001-1v-2.3A7 7 0 0012 2z" />
                </svg>
            </span>
            <div>
                <h2 class="text-lg font-semibold text-[#14233b]">Temuan utama</h2>
                <p id="temuan" class="mt-1 text-base leading-relaxed text-[#14233b]"></p>
            </div>
        </section>

        {{-- Wordcloud --}}
        <div id="awan" class="grid gap-5 md:grid-cols-2">
            <section id="kotak-pos" class="rounded-2xl bg-[#8fb8e8] p-5 shadow-sm">
                <h2 class="mb-3 flex items-center gap-2 text-lg font-semibold text-[#14233b]">
                    <span class="h-3 w-3 rounded-full bg-[#3ddc3d]"></span>Kata paling sering: positif
                </h2>
                <div id="awan-pos"
                    class="flex min-h-48 flex-wrap items-center justify-center gap-x-4 gap-y-1 rounded-xl bg-white/90 p-4 text-[#146c14]"></div>
            </section>
            <section id="kotak-neg" class="rounded-2xl bg-[#8fb8e8] p-5 shadow-sm">
                <h2 class="mb-3 flex items-center gap-2 text-lg font-semibold text-[#14233b]">
                    <span class="h-3 w-3 rounded-full bg-[#e03b3b]"></span>Kata paling sering: negatif
                </h2>
                <div id="awan-neg"
                    class="flex min-h-48 flex-wrap items-center justify-center gap-x-4 gap-y-1 rounded-xl bg-white/90 p-4 text-[#a31f1f]"></div>
            </section>
        </div>

        {{-- Contoh --}}
        <section class="rounded-2xl bg-[#8fb8e8] p-5 shadow-sm">
            <h2 class="mb-3 text-lg font-semibold text-[#14233b]">Contoh ulasan representatif</h2>
            <div id="contoh" class="grid gap-5 md:grid-cols-2"></div>
        </section>

        {{-- Daftar --}}
        <section class="rounded-2xl bg-[#8fb8e8] p-5 shadow-sm">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold text-[#14233b]">Semua ulasan terfilter</h2>
                <span id="jumlah" class="rounded-full bg-white/60 px-3 py-1 text-sm font-medium text-[#14233b]"></span>
            </div>
            <div class="relative">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" viewBox="0 0 24 24"
                    fill="currentColor" aria-hidden="true">
                    <path d="M15.5 14h-.8l-.3-.3A6.5 6.5 0 109.5 16a6.5 6.5 0 004.2-1.6l.3.3v.8l5 5 1.5-1.5-5-5zm-6 0a4.5 4.5 0 110-9 4.5 4.5 0 010 9z" />
                </svg>
                <input id="cari" placeholder="Cari kata…" aria-label="Cari kata"
                    class="w-full rounded-xl border-0 bg-white py-2.5 pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b]">
            </div>
            <div id="daftar" class="mt-3 max-h-96 space-y-2 overflow-auto rounded-xl bg-white/90 p-3"></div>
        </section>

        <p class="text-sm text-[#14233b]/70">Sentimen mengikuti hasil klasifikasi yang tersimpan di database. Kategori dibuat dengan pencocokan kata kunci, sehingga ada kemungkinan salah kelompok.</p>
    </div>
@endsection

@push('scripts')
<script>
window.DATA = {{ Illuminate\Support\Js::from($data) }};

const { c: KATEGORI, r: ULASAN } = window.DATA;
const $ = (id) => document.getElementById(id);

// Urutan mengikuti daftar kategori di controller
const TEMUAN = [
    'Keluhan berkisar pada kode bayar yang gagal didapat dan status pajak yang tidak berubah setelah membayar.',
    'Keluhan tajam pada input nomor rangka, verifikasi Polda yang gagal, dan proses yang ribet. Prioritas perbaikan.',
    'Pengguna mengeluhkan pengecekan yang gagal atau data kendaraan yang tidak ditemukan.',
    'Rating positif lebih banyak, tetapi sering berisi pertanyaan tentang langkah setelah membayar.',
    'Mayoritas negatif: error, loading terus, keluar sendiri, atau bermasalah setelah pembaruan.',
    'Datanya sangat sedikit, jadi belum bisa disimpulkan.',
    'Hanya satu ulasan, jadi belum bisa disimpulkan.',
    'Data sedikit. Sebagian pengguna meminta respons atau penjelasan dari petugas.',
    'Terbelah: sebagian merasa terbantu, sebagian lain merasa ribet dan susah.',
    'Kebanyakan komentar pendek dan umum tanpa menyebut fitur.',
];
const TEMUAN_UMUM = 'Ulasan negatif lebih dominan, terutama soal pembayaran, verifikasi data, serta error dan loading.';

const STOPWORDS = new Set(('yang dan di ke dari ini itu nya saya aku tidak nih sih kok lah ya y d ga gak bisa udh sudah ud mau apa ' +
    'aplikasi ada juga untuk dengan atau kalau kalo jadi lagi pak aja saja dong buat pada sama no belum baru akan harus bagi via klo yg tak').split(' '));

const WARNA = { Pos: 'bg-[#3ddc3d]', Net: 'bg-[#b0b0b0]', Neg: 'bg-[#e03b3b]' };
const BORDER = { Pos: 'border-[#1f9d1f]', Net: 'border-[#6f6f6f]', Neg: 'border-[#a31f1f]' };
const LABEL = { Pos: 'Positif', Net: 'Netral', Neg: 'Negatif' };
const BADGE = {
    Pos: 'bg-[#3ddc3d]/25 text-[#146c14]',
    Net: 'bg-[#b0b0b0]/30 text-[#4a4a4a]',
    Neg: 'bg-[#e03b3b]/20 text-[#a31f1f]',
};
const PILIHAN = { all: 'Semua', Pos: 'Positif', Neg: 'Negatif' };

const state = { kategori: -1, sentimen: 'all' };

// Format ulasan: [teks, rating, sentimen, idKategori[], teksBersih]
const dalamKategori = (u) => state.kategori < 0 || u[3].includes(state.kategori);
const sesuaiSentimen = (s) => state.sentimen === 'all' || state.sentimen === s;
const hitung = (list, s) => list.filter((u) => u[2] === s).length;
const escapeHtml = (t) => t.replace(/[&<>"]/g, (ch) => `&#${ch.charCodeAt(0)};`);
const kosong = (pesan) => `<p class="py-6 text-center text-sm text-slate-600">${pesan}</p>`;
const bintang = (n) => '★'.repeat(n) + '☆'.repeat(5 - n);

const kartu = (u, tampilBadge = false) => `
    <blockquote class="rounded-xl border-l-4 bg-[#dceaf9] px-4 py-3 text-sm leading-relaxed text-slate-900 ${BORDER[u[2]]}">
        ${escapeHtml(u[0])}
        <footer class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-slate-600">
            ${tampilBadge ? `<span class="rounded-full px-2.5 py-0.5 font-semibold ${BADGE[u[2]]}">${LABEL[u[2]]}</span>` : ''}
            ${u[1] ? `<span aria-label="Rating ${u[1]} dari 5"><span class="text-[#14233b]">${bintang(u[1])}</span></span>` : ''}
        </footer>
    </blockquote>`;

function renderRingkasan(list) {
    const chip = (s) => `<span class="inline-flex items-center gap-1.5 rounded-full bg-white/70 px-3 py-1">
        <span class="h-2.5 w-2.5 rounded-full ${WARNA[s]}"></span>${hitung(list, s)} ${LABEL[s].toLowerCase()}</span>`;
    $('ringkasan').innerHTML =
        `<span class="rounded-full bg-[#14233b] px-3 py-1 font-semibold text-white">${list.length} ulasan</span>` +
        ['Pos', 'Net', 'Neg'].map(chip).join('');
}

function renderTombol() {
    $('sentimen').innerHTML = Object.entries(PILIHAN).map(([nilai, label]) => {
        const aktif = state.sentimen === nilai;
        return `<button data-nilai="${nilai}" aria-pressed="${aktif}"
            class="rounded-full px-4 py-1.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b] ${aktif ? 'bg-[#14233b] text-white shadow' : 'text-[#14233b] hover:bg-white/70'}">${label}</button>`;
    }).join('');
}

function renderGrafik() {
    const grup = KATEGORI.map((_, i) => ULASAN.filter((u) => u[3].includes(i)));
    const maks = Math.max(1, ...grup.map((g) => g.length));

    $('grafik').innerHTML = KATEGORI.map((nama, i) => {
        const batang = Object.keys(WARNA).filter(sesuaiSentimen).map((s) =>
            `<span class="${WARNA[s]}" title="${LABEL[s]}: ${hitung(grup[i], s)}" style="width:${(hitung(grup[i], s) / maks) * 100}%"></span>`
        ).join('');
        const total = state.sentimen === 'all' ? grup[i].length : hitung(grup[i], state.sentimen);
        const aktif = state.kategori === i;

        return `<button data-id="${i}" aria-pressed="${aktif}"
            class="grid w-full grid-cols-[7rem_1fr_2.5rem] items-center gap-3 rounded-lg px-2 py-1.5 text-left text-sm text-[#14233b] transition hover:bg-[#dceaf9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b] md:grid-cols-[14rem_1fr_2.5rem] ${aktif ? 'bg-[#dceaf9] font-semibold ring-2 ring-[#14233b]/30' : ''}">
            <span class="truncate" title="${nama}">${nama}</span>
            <span class="flex h-3.5 overflow-hidden rounded-full bg-[#dceaf9]">${batang}</span>
            <b class="text-right tabular-nums">${total}</b>
        </button>`;
    }).join('');
}

function renderAwan(id, list) {
    const frekuensi = {};
    list.forEach((u) => new Set(u[4].split(/\s+/)).forEach((kata) => {
        if (kata.length > 1 && !STOPWORDS.has(kata)) frekuensi[kata] = (frekuensi[kata] || 0) + 1;
    }));

    const teratas = Object.entries(frekuensi).sort((a, b) => b[1] - a[1]).slice(0, 35);
    const maks = teratas[0]?.[1] || 1;

    $(id).innerHTML = teratas
        .sort((a, b) => a[0].localeCompare(b[0]))
        .map(([kata, n]) => `<span title="${n} ulasan" class="font-semibold leading-tight" style="font-size:${14 + 28 * Math.sqrt(n / maks)}px;opacity:${0.55 + 0.45 * Math.sqrt(n / maks)}">${escapeHtml(kata)}</span>`)
        .join('') || kosong('Belum ada ulasan.');
}

function renderContoh(list) {
    $('contoh').innerHTML = ['Pos', 'Neg'].filter(sesuaiSentimen).map((s) => {
        const pilihan = list
            .filter((u) => u[2] === s && u[0].length > 30)
            .sort((a, b) => Math.abs(a[0].length - 110) - Math.abs(b[0].length - 110))
            .slice(0, 3);
        return `<div class="space-y-2">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-[#14233b]"><span class="h-2.5 w-2.5 rounded-full ${WARNA[s]}"></span>${LABEL[s]}</h3>
            ${pilihan.map((u) => kartu(u)).join('') || kosong('Tidak ada contoh.')}
        </div>`;
    }).join('');
}

function renderDaftar() {
    const kunci = $('cari').value.toLowerCase();
    const hasil = ULASAN.filter((u) => dalamKategori(u) && sesuaiSentimen(u[2]) && u[0].toLowerCase().includes(kunci));
    $('jumlah').textContent = `${hasil.length} ulasan`;
    $('daftar').innerHTML = hasil.map((u) => kartu(u, true)).join('') || kosong('Tidak ada ulasan yang cocok.');
}

function render() {
    const list = ULASAN.filter(dalamKategori);

    $('kategori').value = state.kategori;
    renderRingkasan(list);
    $('temuan').textContent = TEMUAN[state.kategori] ?? TEMUAN_UMUM;
    $('kotak-pos').hidden = state.sentimen === 'Neg';
    $('kotak-neg').hidden = state.sentimen === 'Pos';
    $('awan').classList.toggle('md:grid-cols-2', state.sentimen === 'all');

    renderTombol();
    renderGrafik();
    renderAwan('awan-pos', list.filter((u) => u[2] === 'Pos'));
    renderAwan('awan-neg', list.filter((u) => u[2] === 'Neg'));
    renderContoh(list);
    renderDaftar();
}

$('kategori').innerHTML = '<option value="-1">Semua kategori</option>' +
    KATEGORI.map((nama, i) => `<option value="${i}">${nama}</option>`).join('');

$('kategori').addEventListener('change', (e) => {
    state.kategori = Number(e.target.value);
    render();
});
$('sentimen').addEventListener('click', (e) => {
    const tombol = e.target.closest('button');
    if (!tombol) return;
    state.sentimen = tombol.dataset.nilai;
    render();
});
$('grafik').addEventListener('click', (e) => {
    const tombol = e.target.closest('button');
    if (!tombol) return;
    state.kategori = Number(tombol.dataset.id);
    render();
});
$('cari').addEventListener('input', renderDaftar);

render();
</script>
@endpush
