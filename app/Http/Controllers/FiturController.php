<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FiturController extends Controller
{
    private const KATEGORI = [
        'Pembayaran & kode bayar' => 'bayar|kode|transfer|bank|bni|bca|mandiri|briva|virtual|indomaret|gopay|tokopedia|atm',
        'Verifikasi & input data' => 'verifikasi|rangka|nik|ktp|daftar|login|registrasi|masuk(?:in|kan)?|nopol|nomor polisi|plat|polda|data',
        'Cek info pajak & kendaraan' => 'cek|check|info|njkb|tagih|tunggak',
        'Pengesahan STNK' => 'stnk|sah|pengesahan|kesah|bpkb|tbpkb|skpd|cetak|struk|bukti',
        'Error, loading & server' => 'error|eror|loading|lemot|lambat|server|ganggu|keluar|kluar|buka|crash|force close|bug|update',
        'Antrean' => 'antr[ie]',
        'Notifikasi' => 'notif|sms|email|pemberitahuan',
        'Layanan bantuan & respons' => 'admin|respon|cs|layan|hubung|telp|tolong jawab',
        'Kemudahan & tampilan' => 'mudah|praktis|bantu|simpel|simple|ribet|susah|sulit|tampil|bagus|mantap|mantab',
    ];

    public function index()
    {
        $kode = ['positif' => 'Pos', 'netral' => 'Net', 'negatif' => 'Neg'];
        $fallbackIdx = count(self::KATEGORI);

        $ulasan = Review::query()
            ->where('status', 'done')
            ->whereNotNull('label')
            ->latest()
            ->get()
            ->map(function (Review $r) use ($kode, $fallbackIdx) {
                $teks = mb_strtolower((string) $r->text);
                $cocok = [];

                foreach (array_values(self::KATEGORI) as $i => $pola) {
                    if (@preg_match('/(?:'.$pola.')/u', $teks) === 1) {
                        $cocok[] = $i;
                    }
                }

                $labelKey = strtolower(trim((string) $r->label));
                $bersih = trim((string) preg_replace('/[^\p{L}]+/u', ' ', $teks));

                return [
                    (string) $r->text,
                    (int) ($r->rating ?? 0),
                    $kode[$labelKey] ?? 'Net',
                    $cocok ?: [$fallbackIdx],
                    $bersih,
                ];
            })
            ->values();

        $kategoriNama = [...array_keys(self::KATEGORI), 'Umum / lainnya'];

        // Siapkan payload untuk API TF-IDF Python
        $payloadUlasan = $ulasan->map(fn ($u) => [
            'text' => $u[0],
            'label' => $u[2],
            'kategori' => $u[3],
        ])->values()->all();

        $cacheKey = 'temuan_tfidf_'.md5($ulasan->count().json_encode($payloadUlasan));
        $temuanData = Cache::get($cacheKey);
        $errorPesan = 'Insight otomatis belum tersedia.';

        if (! $temuanData) {
            try {
                $response = Http::timeout(10)->post('http://127.0.0.1:8001/generate-temuan', [
                    'kategori_nama' => $kategoriNama,
                    'ulasan' => $payloadUlasan,
                ]);

                if ($response->successful()) {
                    $temuanData = $response->json();
                    Cache::put($cacheKey, $temuanData, now()->addMinutes(10));
                } else {
                    $errorPesan = 'HTTP '.$response->status().': '.$response->body();
                }
            } catch (\Throwable $e) {
                $errorPesan = 'Error koneksi: '.$e->getMessage();
            }
        }

        if (! $temuanData) {
            $temuanData = [
                'temuan' => array_fill(0, count($kategoriNama), $errorPesan),
                'temuan_umum' => $errorPesan,
            ];
        }

        $data = [
            'c' => $kategoriNama,
            'r' => $ulasan,
            't' => $temuanData['temuan'],
            'tu' => $temuanData['temuan_umum'],
        ];

        return view('analysis.analisis', compact('data'));
    }
}
