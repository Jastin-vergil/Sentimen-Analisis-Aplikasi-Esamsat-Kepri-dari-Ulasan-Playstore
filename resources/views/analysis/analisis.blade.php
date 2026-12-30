@extends('layouts.sidebar')
@section('title', 'Analisis per Fitur')
@section('content')
    <div class="space-y-5 font-sans text-[#14233b] antialiased">
        <header>
            <h1 class="text-3xl font-bold tracking-tight">Analisis per Fitur</h1>
            <div id="ringkasan" class="mt-3 flex flex-wrap items-center gap-2 text-xs font-medium"></div>
        </header>

        {{-- Filter: tetap terlihat saat halaman digulir --}}
        <section class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#8fb8e8] shadow-sm p-4">
            <div class="flex items-center gap-3">
                <label for="kategori" class="text-sm font-semibold">Fitur</label>
                <select id="kategori"
                    class="min-w-56 rounded-xl border-0 bg-white px-4 py-2.5 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b]"></select>
            </div>
            <div id="sentimen" class="flex rounded-full bg-white/60 p-1" role="group" aria-label="Filter sentimen"></div>
        </section>

        {{-- Angka utama --}}
        <section id="analisis-sentimen" class="space-y-4 rounded-2xl bg-[#8fb8e8] shadow-sm p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold">Analisis sentimen</h2>
                <span id="status-sentimen"></span>
            </div>
            <div id="kpi-sentimen" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"></div>
        </section>

        {{-- Proporsi dan rating --}}
        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5">
                <h2 class="mb-4 text-base font-semibold">Proporsi sentimen</h2>
                <div class="rounded-xl bg-white/90 p-4">
                <div id="proporsi-bar" class="flex h-5 w-full overflow-hidden rounded-full bg-slate-200"></div>
                <p id="proporsi-label" class="mt-3 text-sm font-medium tabular-nums text-slate-600"></p>
                </div>
            </section>
            <section class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5">
                <h2 class="mb-3 text-base font-semibold">Distribusi rating bintang</h2>
                <div id="distribusi-rating" class="space-y-1.5 rounded-xl bg-white/90 p-4"></div>
            </section>
        </div>

        {{-- Grafik dan ringkasan --}}
        <div class="grid items-start gap-5 xl:grid-cols-5">
            <section class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5 xl:col-span-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold">Sentimen per kategori</h2>
                    <div class="flex items-center gap-4 text-xs font-medium">
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#3ddc3d]"></span>Positif</span>
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#f5c518]"></span>Netral</span>
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#e03b3b]"></span>Negatif</span>
                    </div>
                </div>
                <p class="mb-3 mt-1 text-xs text-[#14233b]/75">Panjang batang menunjukkan jumlah ulasan. Klik untuk memilih fitur.</p>
                <div id="grafik" class="space-y-1 rounded-xl bg-white/90 p-3"></div>
            </section>

            <section class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5 xl:col-span-2">
                <h2 class="mb-2 text-base font-semibold">Ringkasan analisis</h2>
                <p id="narasi-sentimen" class="rounded-xl bg-[#dceaf9] p-4 text-sm leading-relaxed"></p>
                <div id="detail-keluhan" class="mt-4 hidden rounded-xl bg-white p-4">
                    <h3 class="mb-2 text-sm font-semibold text-[#a31f1f]">Keluhan dominan</h3>
                    <div id="tag-keluhan" class="mb-2 flex flex-wrap gap-1.5"></div>
                    <p id="deskripsi-keluhan" class="text-xs leading-relaxed"></p>
                </div>
            </section>
        </div>

        {{-- Wordcloud --}}
        <div id="awan" class="grid gap-5 md:grid-cols-2">
            <section id="kotak-pos" class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5">
                <h2 class="mb-3 flex items-center gap-2 text-base font-semibold"><span class="h-3 w-3 rounded-full bg-[#3ddc3d]"></span>Kata paling sering: positif</h2>
                <div id="awan-pos" class="rounded-xl bg-white/90 p-4 flex min-h-48 flex-wrap content-center items-center justify-center gap-x-4 gap-y-1 text-[#146c14]"></div>
            </section>
            <section id="kotak-neg" class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5">
                <h2 class="mb-3 flex items-center gap-2 text-base font-semibold"><span class="h-3 w-3 rounded-full bg-[#e03b3b]"></span>Kata paling sering: negatif</h2>
                <div id="awan-neg" class="rounded-xl bg-white/90 p-4 flex min-h-48 flex-wrap content-center items-center justify-center gap-x-4 gap-y-1 text-[#a31f1f]"></div>
            </section>
        </div>

        {{-- Contoh ulasan: kolom menyesuaikan filter --}}
        <section class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5">
            <h2 class="mb-3 text-base font-semibold">Contoh ulasan representatif</h2>
            <div id="contoh" class="rounded-xl bg-white/90 p-4 grid grid-cols-[repeat(auto-fit,minmax(15rem,1fr))] items-start gap-4"></div>
        </section>

        {{-- Semua ulasan --}}
        <section class="rounded-2xl bg-[#8fb8e8] shadow-sm p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold">Semua ulasan terfilter</h2>
                <span id="jumlah" class="rounded-full bg-white/60 px-3 py-1 text-xs font-semibold tabular-nums"></span>
            </div>
            <input id="cari" placeholder="Cari kata…" aria-label="Cari kata"
                class="w-full rounded-xl border-0 bg-white px-4 py-2.5 text-sm placeholder:text-slate-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b]">
            <div id="daftar" class="mt-3 max-h-96 space-y-2 overflow-auto rounded-xl bg-white/90 p-3"></div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
window.DATA = {{ Illuminate\Support\Js::from($data) }};

const { c: KATEGORI, r: ULASAN } = window.DATA;
const $ = (id) => document.getElementById(id);

const STOPWORDS = new Set((
    'yang yg dan di ke dari dr ini itu untuk utk dengan dgn pada adalah atau juga jg ada nya ny nyaa ' +
    'saya sy sya aku ku kami kita anda kalian bisa bs bsa tidak tdk tak gak ga gk g ngk ngak ngga nda ' +
    'mau akan sudah sdh udah udh uda ud dah belum blom baru br harus hrs harusnya mesti seharusnya ' +
    'buat bt jadi jd kalau kalo klo klu karena krn krna karna tapi tetapi tp tpi padahal cuma cm hanya ' +
    'lagi lg terus trs trus malah sekarang skrng setelah stlh sebelum sblm sebelumnya selanjutnya ' +
    'sama ama biar supaya agar pas saat ketika masih msh apa apakah apalagi kenapa knp gimana bagaimana ' +
    'gini gitu berapa mana kemana kok lah la sih nih ni tuh dong deh ya yah iya ja aj aja saja pun per ' +
    'para no d y e n t an lebih sangat sgt sekali banget bgt amat terlalu dulu lalu tadi mending langsung ' +
    'sesuai waktu hari tahun kali semua smua banyak byk beberapa setiap tiap segala lain memang mmg emang ' +
    'tetap ttp sedang pernah mungkin pasti bukan sendiri dalam atas bawah depan belakang luar terkait ' +
    'tersebut bahwa serta misal apabila jika jgn kepada pihak orang masyarakat warga kawan selamat siang ' +
    'alhamdulillah digunakan gunakan pakai pake dipakai lewat lwt coba nyoba dicoba mencoba kasih memberi ' +
    'melalui melakukan dilakukan lakukan mendapatkan dapat dibuat bikin punya ambil beli tinggal masuk keluar ' +
    'buka isi cari lihat tulis dibaca virus meraja minta datang kerja tanya bertanya komen tau katanya telah akhirnya ' +
    'kembali cukup kurang selalu sering makin semakin segera pertama terakhir awal ujung rata besar beda ' +
    'berbeda bagian hasil detail hal pak bu bapak ibu min admin kak bang mas mbak boss mohon tolong maaf ' +
    'permisi izin ijin pls please becus nama mulu plat lama buang berguna digit guna hapus tolol terjadi ' +
    'update njkb saran terima terimakasih aplikasi aplikasinya apk app esamsat samsat kepri it ' +
    'bayar pajak pembayaran pelayanan proses denda tempo jatuh data info kantor kendaraan kode ktp motor ' +
    'nomor online pemerintah polda rangka stnk cek akses indomaret skpd pengiriman dikirim kerumah penyesuaian ' +
    'perlu boleh masa kena sampai seperti semoga pakailah utamakan diperbaharui corona pendemi pandemi new normal juni dipaksakan ' +
    'byar dgunakan ksih trima blng kemaren lela biaya syarat budidayakan melacak real ' +
    'kan ingin giliran negara bermotor terdaftar masukin ngecek oon parah tengah ajalah bawaan daerah dana ' +
    'diletakkan angka bintang gagu jelas nilai bni foto ketik pemilik aalagiklo bodoh berfungsi eror error ' +
    'payah nggak muter mudah perbaikan persulit sekelas alamat makan malu masukan masukkan pemda post ' +
    'tanjungpinang tertera upgrade ' +
    'button home interfacenya jaraknya jual kadang kemudahan klik menit nak senang tampilan ' +
    'akhir apaan bulan dipake fitur dipersulit keterangan liat memasukan pajaknya setahun solusinya'
).split(/\s+/));

const WARNA = { Pos: 'bg-[#3ddc3d]', Net: 'bg-[#f5c518]', Neg: 'bg-[#e03b3b]' };
const BORDER = { Pos: 'border-[#1f9d1f]', Net: 'border-[#d4a000]', Neg: 'border-[#a31f1f]' };
const LABEL = { Pos: 'Positif', Net: 'Netral', Neg: 'Negatif' };
const BADGE = {
    Pos: 'bg-[#3ddc3d]/25 text-[#146c14]',
    Net: 'bg-[#f5c518]/30 text-[#856404]',
    Neg: 'bg-[#e03b3b]/20 text-[#a31f1f]',
};
const PILIHAN = { all: 'Semua', Pos: 'Positif', Net: 'Netral', Neg: 'Negatif' };

const state = { kategori: -1, sentimen: 'all' };

// Format ulasan: [teks, rating, sentimen, idKategori[], teksBersih]
const dalamKategori = (u) => state.kategori < 0 || u[3].includes(state.kategori);
const sesuaiSentimen = (s) => state.sentimen === 'all' || state.sentimen === s;
const hitung = (list, s) => list.filter((u) => u[2] === s).length;
const escapeHtml = (t) => String(t).replace(/[&<>"]/g, (ch) => `&#${ch.charCodeAt(0)};`);
const kosong = (pesan) => `<p class="py-6 text-center text-sm font-medium text-slate-500">${pesan}</p>`;
const bintang = (n) => '★'.repeat(n) + '☆'.repeat(5 - n);

const kartu = (u, tampilBadge = false) => `
    <blockquote class="rounded-xl border-l-4 bg-[#dceaf9] px-4 py-3 text-sm leading-relaxed text-slate-900 ${BORDER[u[2]]}">
        ${escapeHtml(u[0])}
        <footer class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-600">
            ${tampilBadge ? `<span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold tracking-wide ${BADGE[u[2]]}">${LABEL[u[2]]}</span>` : ''}
            ${u[1] ? `<span aria-label="Rating ${u[1]} dari 5"><span class="text-xs tracking-widest text-[#14233b]">${bintang(u[1])}</span></span>` : ''}
        </footer>
    </blockquote>`;

function ambilKataNegatif(ulasanNegatif, batas = 5) {
    const frek = {};
    ulasanNegatif.forEach((u) => {
        new Set(String(u[4] || '').toLowerCase().split(/\s+/)).forEach((kata) => {
            if (kata.length > 2 && !STOPWORDS.has(kata)) {
                frek[kata] = (frek[kata] || 0) + 1;
            }
        });
    });
    return Object.entries(frek)
        .sort((a, b) => b[1] - a[1])
        .slice(0, batas);
}

function hitungFrekuensi(list) {
    const frek = {};
    list.forEach((u) => {
        new Set(String(u[4] || '').toLowerCase().split(/\s+/)).forEach((kata) => {
            if (kata.length > 2 && !STOPWORDS.has(kata)) {
                frek[kata] = (frek[kata] || 0) + 1;
            }
        });
    });
    return frek;
}

function renderAwanSentimen(id, listUtama, listLawan) {
    const frekUtama = hitungFrekuensi(listUtama);
    const frekLawan = hitungFrekuensi(listLawan);

    const skor = Object.entries(frekUtama)
        .map(([kata, n]) => {
            const nLawan = frekLawan[kata] || 0;
            const total = n + nLawan;
            const dominasi = n / total;
            return { kata, n, dominasi, bobot: n * dominasi };
        })
        .filter((x) => x.dominasi >= 0.65)
        .sort((a, b) => b.bobot - a.bobot)
        .slice(0, 30);

    const maks = skor[0]?.n || 1;

    $(id).innerHTML = skor
        .sort((a, b) => a.kata.localeCompare(b.kata))
        .map(({ kata, n }) =>
            `<span title="${n} ulasan" class="font-semibold leading-tight tracking-tight" style="font-size:${14 + 26 * Math.sqrt(n / maks)}px;opacity:${0.55 + 0.45 * Math.sqrt(n / maks)}">${escapeHtml(kata)}</span>`
        )
        .join('') || kosong('Belum ada kata khas.');
}

function renderRingkasan(list) {
    const chip = (s) => `<span class="inline-flex items-center gap-1.5 rounded-full bg-white/70 px-3 py-1 tabular-nums">
        <span class="h-2 w-2 rounded-full ${WARNA[s]}"></span>${hitung(list, s)} ${LABEL[s].toLowerCase()}</span>`;
    $('ringkasan').innerHTML =
        `<span class="rounded-full bg-[#14233b] px-3 py-1 text-xs font-semibold tabular-nums text-white">${list.length} ulasan</span>` +
        ['Pos', 'Net', 'Neg'].map(chip).join('');
}

function renderAnalisisSentimen(list) {
    const total = list.length;
    const pos = hitung(list, 'Pos');
    const net = hitung(list, 'Net');
    const neg = hitung(list, 'Neg');

    const persen = (n) => (total ? ((n / total) * 100).toFixed(1) : '0.0');
    const pPos = Number(persen(pos));
    const pNet = Number(persen(net));
    const pNeg = Number(persen(neg));

    const skor = total ? Math.round(((pos - neg) / total) * 100) : 0;
    const ulasanBerRating = list.filter((u) => u[1] > 0);
    const rataRating = ulasanBerRating.length
        ? (ulasanBerRating.reduce((a, u) => a + u[1], 0) / ulasanBerRating.length).toFixed(2)
        : '-';

    let status = 'Netral';
    let warnaStatus = 'bg-[#f5c518]/40 text-[#856404]';
    if (skor >= 25) {
        status = 'Sangat Positif';
        warnaStatus = 'bg-[#3ddc3d]/30 text-[#146c14]';
    } else if (skor >= 5) {
        status = 'Cenderung Positif';
        warnaStatus = 'bg-[#3ddc3d]/25 text-[#146c14]';
    } else if (skor <= -25) {
        status = 'Sangat Negatif';
        warnaStatus = 'bg-[#e03b3b]/25 text-[#a31f1f]';
    } else if (skor <= -5) {
        status = 'Cenderung Negatif';
        warnaStatus = 'bg-[#e03b3b]/20 text-[#a31f1f]';
    }

    const badgeStatus = $('status-sentimen');
    badgeStatus.textContent = total ? `Sentimen: ${status}` : 'Belum ada data';
    badgeStatus.className = `rounded-full px-3 py-1 text-xs font-semibold tracking-wide ${total ? warnaStatus : 'bg-white/70 text-[#14233b]'}`;

    const kpiCard = (label, nilai, sub, warnaTeks = 'text-[#14233b]') => `
        <div class="rounded-xl bg-white/90 p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">${label}</p>
            <p class="mt-1 text-2xl font-bold tracking-tight tabular-nums ${warnaTeks}">${nilai}</p>
            <p class="mt-0.5 text-xs font-medium tabular-nums text-slate-500">${sub}</p>
        </div>`;

    $('kpi-sentimen').innerHTML = [
        kpiCard('Positif', `${persen(pos)}%`, `${pos} dari ${total} ulasan`, 'text-[#146c14]'),
        kpiCard('Netral', `${persen(net)}%`, `${net} dari ${total} ulasan`, 'text-[#856404]'),
        kpiCard('Negatif', `${persen(neg)}%`, `${neg} dari ${total} ulasan`, 'text-[#a31f1f]'),
        kpiCard(
            'Net Sentiment',
            `${skor > 0 ? '+' : ''}${skor}`,
            `Rata-rata rating: ${rataRating} / 5`,
            skor > 0 ? 'text-[#146c14]' : skor < 0 ? 'text-[#a31f1f]' : 'text-[#14233b]'
        ),
    ].join('');

    $('proporsi-label').textContent = `Pos ${persen(pos)}% • Net ${persen(net)}% • Neg ${persen(neg)}%`;
    $('proporsi-bar').innerHTML = total
        ? `<span class="bg-[#3ddc3d] transition-all" style="width:${pPos}%" title="Positif: ${pos} (${pPos}%)"></span>
           <span class="bg-[#f5c518] transition-all" style="width:${pNet}%" title="Netral: ${net} (${pNet}%)"></span>
           <span class="bg-[#e03b3b] transition-all" style="width:${pNeg}%" title="Negatif: ${neg} (${pNeg}%)"></span>`
        : '';

    const boxKeluhan = $('detail-keluhan');
    const tagKeluhan = $('tag-keluhan');
    const deskKeluhan = $('deskripsi-keluhan');

    if (!total) {
        $('narasi-sentimen').textContent = 'Belum ada ulasan pada kategori ini untuk dianalisis.';
        boxKeluhan.classList.add('hidden');
    } else {
        const namaFokus = state.kategori < 0 ? 'semua fitur' : `fitur "${KATEGORI[state.kategori]}"`;
        const dominan = [
            { nama: 'positif', jumlah: pos },
            { nama: 'netral', jumlah: net },
            { nama: 'negatif', jumlah: neg },
        ].sort((a, b) => b.jumlah - a.jumlah)[0];

        let kalimat = `Pada ${namaFokus}, terdapat ${total} ulasan yang didominasi sentimen ${dominan.nama} (${persen(dominan.jumlah)}%). `;
        kalimat += `Skor sentimen bersih tercatat ${skor > 0 ? '+' : ''}${skor} dengan rata-rata rating ${rataRating} dari 5. `;

        let targetNegatif = list.filter((u) => u[2] === 'Neg');
        let labelFiturKeluhan = namaFokus;

        if (state.kategori < 0 && KATEGORI.length > 0) {
            const perFitur = KATEGORI.map((nama, i) => {
                const g = ULASAN.filter((u) => u[3].includes(i));
                const gNeg = g.filter((u) => u[2] === 'Neg');
                const nPos = hitung(g, 'Pos');
                return {
                    nama,
                    total: g.length,
                    negList: gNeg,
                    rPos: g.length ? nPos / g.length : 0,
                    rNeg: g.length ? gNeg.length / g.length : 0,
                };
            }).filter((x) => x.total > 0);

            if (perFitur.length) {
                const terbaik = [...perFitur].sort((a, b) => b.rPos - a.rPos)[0];
                const terburuk = [...perFitur].sort((a, b) => b.rNeg - a.rNeg)[0];

                kalimat += `Apresiasi tertinggi ada pada fitur "${terbaik.nama}" (${(terbaik.rPos * 100).toFixed(0)}% positif).`;

                if (terburuk.negList.length > 0) {
                    targetNegatif = terburuk.negList;
                    labelFiturKeluhan = `fitur "${terburuk.nama}" (${terburuk.negList.length} keluhan / ${(terburuk.rNeg * 100).toFixed(0)}%)`;
                }
            }
        }

        $('narasi-sentimen').textContent = kalimat;

        if (targetNegatif.length > 0) {
            const kataTeratas = ambilKataNegatif(targetNegatif, 5);
            tagKeluhan.innerHTML = kataTeratas
                .map(([kata, n]) =>
                    `<span class="rounded-full bg-[#e03b3b]/15 px-2.5 py-0.5 text-xs font-medium text-[#a31f1f]">${escapeHtml(kata)} <b class="font-semibold tabular-nums">(${n})</b></span>`
                )
                .join('');

            const contoh = [...targetNegatif]
                .filter((u) => u[0].length > 20)
                .sort((a, b) => Math.abs(a[0].length - 90) - Math.abs(b[0].length - 90))[0];

            const daftarKata = kataTeratas.slice(0, 3).map(([k]) => `"${k}"`).join(', ');
            let teksDetail = `Isu paling sering muncul di ${labelFiturKeluhan}`;
            if (daftarKata) teksDetail += ` berkaitan dengan kata ${daftarKata}`;
            teksDetail += '.';
            if (contoh) {
                const potongan = contoh[0].length > 130 ? contoh[0].slice(0, 127) + '…' : contoh[0];
                teksDetail += ` Contoh keluhan: "${potongan}"`;
            }

            deskKeluhan.textContent = teksDetail;
            boxKeluhan.classList.remove('hidden');
        } else {
            boxKeluhan.classList.add('hidden');
        }
    }

    $('distribusi-rating').innerHTML = [5, 4, 3, 2, 1].map((r) => {
        const jml = ulasanBerRating.filter((u) => u[1] === r).length;
        const lebar = ulasanBerRating.length ? (jml / ulasanBerRating.length) * 100 : 0;
        const warna = r >= 4 ? 'bg-[#3ddc3d]' : r === 3 ? 'bg-[#f5c518]' : 'bg-[#e03b3b]';
        return `<div class="grid grid-cols-[2.75rem_1fr_2.5rem] items-center gap-2 text-xs font-medium text-[#14233b]">
            <span class="font-semibold tabular-nums">${r} ★</span>
            <span class="h-2.5 overflow-hidden rounded-full bg-[#dceaf9]">
                <span class="block h-full ${warna}" style="width:${lebar}%"></span>
            </span>
            <span class="text-right font-semibold tabular-nums text-slate-600">${jml}</span>
        </div>`;
    }).join('');
}

function renderTombol() {
    $('sentimen').innerHTML = Object.entries(PILIHAN).map(([nilai, label]) => {
        const aktif = state.sentimen === nilai;
        return `<button data-nilai="${nilai}" aria-pressed="${aktif}"
            class="rounded-full px-4 py-1.5 text-xs font-semibold tracking-wide transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b] ${aktif ? 'bg-[#14233b] text-white shadow' : 'text-[#14233b] hover:bg-white/70'}">${label}</button>`;
    }).join('');
}

function renderGrafik() {
    const grup = KATEGORI.map((_, i) => ULASAN.filter((u) => u[3].includes(i)));
    const maks = Math.max(1, ...grup.map((g) => g.length));

    $('grafik').innerHTML = KATEGORI.map((nama, i) => {
        const namaAman = escapeHtml(nama);
        const batang = Object.keys(WARNA).filter(sesuaiSentimen).map((s) =>
            `<span class="${WARNA[s]}" title="${LABEL[s]}: ${hitung(grup[i], s)}" style="width:${(hitung(grup[i], s) / maks) * 100}%"></span>`
        ).join('');
        const total = state.sentimen === 'all' ? grup[i].length : hitung(grup[i], state.sentimen);
        const aktif = state.kategori === i;

        return `<button data-id="${i}" aria-pressed="${aktif}"
            class="grid w-full grid-cols-[7rem_1fr_2.5rem] items-center gap-3 rounded-lg px-2 py-1.5 text-left text-sm font-medium text-[#14233b] transition hover:bg-[#dceaf9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#14233b] md:grid-cols-[14rem_1fr_2.5rem] ${aktif ? 'bg-[#dceaf9] font-semibold ring-2 ring-[#14233b]/30' : ''}">
            <span class="truncate" title="${namaAman}">${namaAman}</span>
            <span class="flex h-3.5 overflow-hidden rounded-full bg-[#dceaf9]">${batang}</span>
            <b class="text-right font-semibold tabular-nums">${total}</b>
        </button>`;
    }).join('');
}

function renderContoh(list) {
    $('contoh').innerHTML = ['Pos', 'Net', 'Neg'].filter(sesuaiSentimen).map((s) => {
        const pilihan = list
            .filter((u) => u[2] === s && u[0].length > 30)
            .sort((a, b) => Math.abs(a[0].length - 110) - Math.abs(b[0].length - 110))
            .slice(0, 3);
        return `<div class="space-y-2">
            <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#14233b]"><span class="h-2.5 w-2.5 rounded-full ${WARNA[s]}"></span>${LABEL[s]}</h3>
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
    renderAnalisisSentimen(list);

    $('awan').classList.toggle('hidden', state.sentimen === 'Net');
    $('kotak-pos').hidden = state.sentimen === 'Neg' || state.sentimen === 'Net';
    $('kotak-neg').hidden = state.sentimen === 'Pos' || state.sentimen === 'Net';
    $('awan').classList.toggle('md:grid-cols-2', state.sentimen === 'all');

    renderTombol();
    renderGrafik();

    const listPos = list.filter((u) => u[2] === 'Pos');
    const listNeg = list.filter((u) => u[2] === 'Neg');
    renderAwanSentimen('awan-pos', listPos, listNeg);
    renderAwanSentimen('awan-neg', listNeg, listPos);

    renderContoh(list);
    renderDaftar();
}

$('kategori').innerHTML = '<option value="-1">Semua kategori</option>' +
    KATEGORI.map((nama, i) => `<option value="${i}">${escapeHtml(nama)}</option>`).join('');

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
    const id = Number(tombol.dataset.id);
    state.kategori = state.kategori === id ? -1 : id;
    render();
});
$('cari').addEventListener('input', renderDaftar);

render();
</script>
@endpush
