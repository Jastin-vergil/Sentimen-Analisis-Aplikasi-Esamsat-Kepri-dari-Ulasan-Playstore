@extends('layouts.sidebar')
@section('title', 'Analisis per Fitur')
@section('content')
    <h1 class="mb-1 text-xl font-bold">Analisis per Fitur</h1>
    <p id="ringkasan" class="mb-4 text-sm"></p>

    <div class="space-y-4">
        <section class="flex flex-wrap gap-2 rounded-lg bg-[#8fb8e8] p-4">
            <select id="kategori" aria-label="Kategori fitur" class="rounded-md border border-[#5f7f9f] bg-white px-3 py-2"></select>
            <div id="sentimen" class="flex gap-2"></div>
        </section>

        <section class="rounded-lg bg-[#8fb8e8] p-4">
            <h2 class="text-lg font-semibold">Sentimen per kategori</h2>
            <p class="mb-2 text-sm text-[#14233b]/70">Panjang batang menunjukkan jumlah ulasan. Klik untuk memilih.</p>
            <div id="grafik" class="rounded bg-white p-2"></div>
        </section>

        <section class="rounded-lg bg-[#8fb8e8] p-4">
            <h2 class="text-lg font-semibold">Temuan utama</h2>
            <p id="temuan"></p>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <section id="kotak-pos" class="rounded-lg bg-[#8fb8e8] p-4">
                <h2 class="text-lg font-semibold text-[#146c14]">Wordcloud positif</h2>
                <div id="awan-pos" class="rounded bg-white p-2 flex min-h-40 flex-wrap items-center justify-center gap-x-3 gap-y-1 text-[#146c14]"></div>
            </section>
            <section id="kotak-neg" class="rounded-lg bg-[#8fb8e8] p-4">
                <h2 class="text-lg font-semibold text-[#a31f1f]">Wordcloud negatif</h2>
                <div id="awan-neg" class="rounded bg-white p-2 flex min-h-40 flex-wrap items-center justify-center gap-x-3 gap-y-1 text-[#a31f1f]"></div>
            </section>
        </div>

        <section class="rounded-lg bg-[#8fb8e8] p-4">
            <h2 class="mb-2 text-lg font-semibold">Contoh ulasan representatif</h2>
            <div id="contoh" class="grid gap-4 md:grid-cols-2"></div>
        </section>

        <section class="rounded-lg bg-[#8fb8e8] p-4">
            <h2 class="mb-2 text-lg font-semibold">Semua ulasan terfilter</h2>
            <input id="cari" placeholder="Cari kata…" aria-label="Cari kata" class="w-full rounded-md border border-[#5f7f9f] bg-white px-3 py-2">
            <div id="daftar" class="rounded bg-white p-2 mt-3 max-h-96 overflow-auto"></div>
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
const PILIHAN = { all: 'Semua', Pos: 'Positif', Neg: 'Negatif' };

const state = { kategori: -1, sentimen: 'all' };

// Format ulasan: [teks, rating, sentimen, idKategori[], teksBersih]
const dalamKategori = (u) => state.kategori < 0 || u[3].includes(state.kategori);
const sesuaiSentimen = (s) => state.sentimen === 'all' || state.sentimen === s;
const hitung = (list, s) => list.filter((u) => u[2] === s).length;
const escapeHtml = (t) => t.replace(/[&<>"]/g, (ch) => `&#${ch.charCodeAt(0)};`);
const kosong = (pesan) => `<p class="text-sm text-slate-600">${pesan}</p>`;

const kartu = (u) => `
    <blockquote class="mb-2 rounded border-l-4 bg-[#dceaf9] px-3 py-2 ${BORDER[u[2]]}">
        ${escapeHtml(u[0])}
        <footer class="text-sm text-slate-600">${u[1] ? `Rating ${u[1]} dari 5` : ''}</footer>
    </blockquote>`;

function renderTombol() {
    $('sentimen').innerHTML = Object.entries(PILIHAN).map(([nilai, label]) => {
        const aktif = state.sentimen === nilai;
        return `<button data-nilai="${nilai}" aria-pressed="${aktif}"
            class="rounded-md border border-[#5f7f9f] px-3 py-2 ${aktif ? 'bg-[#3b4a5a] text-white' : 'bg-white'}">${label}</button>`;
    }).join('');
}

function renderGrafik() {
    const grup = KATEGORI.map((_, i) => ULASAN.filter((u) => u[3].includes(i)));
    const maks = Math.max(1, ...grup.map((g) => g.length));

    $('grafik').innerHTML = KATEGORI.map((nama, i) => {
        const batang = Object.keys(WARNA).filter(sesuaiSentimen).map((s) =>
            `<span class="${WARNA[s]}" title="${s}: ${hitung(grup[i], s)}" style="width:${(hitung(grup[i], s) / maks) * 100}%"></span>`
        ).join('');
        const total = state.sentimen === 'all' ? grup[i].length : hitung(grup[i], state.sentimen);

        return `<button data-id="${i}" class="grid w-full grid-cols-[8rem_1fr_2rem] items-center gap-3 rounded p-1 text-left text-sm md:grid-cols-[14rem_1fr_2rem] ${state.kategori === i ? 'bg-[#dcebff]' : ''}">
            <span>${nama}</span><span class="flex h-4">${batang}</span><b>${total}</b>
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
        .map(([kata, n]) => `<span title="${n} ulasan" style="font-size:${13 + 29 * Math.sqrt(n / maks)}px">${escapeHtml(kata)}</span>`)
        .join('') || kosong('Belum ada ulasan.');
}

function renderContoh(list) {
    $('contoh').innerHTML = ['Pos', 'Neg'].filter(sesuaiSentimen).map((s) => {
        const pilihan = list
            .filter((u) => u[2] === s && u[0].length > 30)
            .sort((a, b) => Math.abs(a[0].length - 110) - Math.abs(b[0].length - 110))
            .slice(0, 3);
        return `<div>${pilihan.map(kartu).join('') || kosong('Tidak ada contoh.')}</div>`;
    }).join('');
}

function renderDaftar() {
    const kunci = $('cari').value.toLowerCase();
    const hasil = ULASAN.filter((u) => dalamKategori(u) && sesuaiSentimen(u[2]) && u[0].toLowerCase().includes(kunci));
    $('daftar').innerHTML = hasil.map(kartu).join('') || kosong('Tidak ada ulasan yang cocok.');
}

function render() {
    const list = ULASAN.filter(dalamKategori);

    $('kategori').value = state.kategori;
    $('ringkasan').textContent = `${list.length} ulasan: ${hitung(list, 'Pos')} positif, ${hitung(list, 'Net')} netral, ${hitung(list, 'Neg')} negatif`;
    $('temuan').textContent = TEMUAN[state.kategori] ?? TEMUAN_UMUM;
    $('kotak-pos').hidden = state.sentimen === 'Neg';
    $('kotak-neg').hidden = state.sentimen === 'Pos';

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
