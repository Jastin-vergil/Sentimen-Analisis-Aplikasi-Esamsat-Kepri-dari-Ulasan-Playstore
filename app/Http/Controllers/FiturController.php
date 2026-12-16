<?php

namespace App\Http\Controllers;

use App\Models\Review;

class FiturController extends Controller
{
    private const KATEGORI = [
        'Pembayaran & kode bayar' => 'bayar|kode|transfer|bank|bni|bca|mandiri|briva|virtual|indomaret|gopay|tokopedia|atm',
        'Verifikasi & input data' => 'verifikasi|rangka|nik\b|ktp|daftar|login|registrasi|masuk(in|kan)? |nopol|nomor polisi|plat|polda|data',
        'Cek info pajak & kendaraan' => 'cek|check|info|njkb|tagih|tunggak',
        'Pengesahan STNK' => 'stnk|sah\b|pengesahan|kesah|tbpkb|skpd|cetak|struk|bukti',
        'Error, loading & server' => 'error|eror|loading|lemot|lambat|server|ganggu|keluar|kluar|buka|crash|force close|bug|update',
        'Antrean' => 'antr[ie]',
        'Notifikasi' => 'notif|sms|email|pemberitahuan',
        'Layanan bantuan & respons' => 'admin|respon|cs\b|layan|hubung|telp|tolong jawab',
        'Kemudahan & tampilan' => 'mudah|praktis|bantu|simpel|simple|ribet|susah|sulit|tampil|bagus|mantap|mantab',
    ];

    public function index()
    {
        $kode = ['positif' => 'Pos', 'netral' => 'Net', 'negatif' => 'Neg'];

        $ulasan = Review::query()
            ->whereNotNull('label')
            ->latest()
            ->get()
            ->map(function (Review $r) use ($kode) {
                $teks = mb_strtolower($r->text);
                $cocok = [];
                foreach (array_values(self::KATEGORI) as $i => $pola) {
                    if (preg_match('/\b(?:'.$pola.')/u', $teks)) {
                        $cocok[] = $i;
                    }
                }

                return [
                    $r->text,
                    (int) $r->rating,
                    $kode[strtolower($r->label)] ?? 'Net',
                    $cocok ?: [count(self::KATEGORI)],
                    trim(preg_replace('/[^\p{L}]+/u', ' ', $teks)),
                ];
            });

        $data = [
            'c' => [...array_keys(self::KATEGORI), 'Umum / lainnya'],
            'r' => $ulasan,
        ];

        return view('analysis.analisis', compact('data'));
    }
}
