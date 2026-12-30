<?php

namespace App\Services;

class TextCleaner
{
    private const SLANG = [
        'gk' => 'tidak', 'ga' => 'tidak', 'gak' => 'tidak', 'nggak' => 'tidak', 'tdk' => 'tidak',
        'ngk' => 'tidak', 'nda' => 'tidak',
        'yg' => 'yang', 'dgn' => 'dengan', 'udh' => 'sudah', 'sdh' => 'sudah', 'udah' => 'sudah',
        'bgt' => 'banget', 'krn' => 'karena', 'tp' => 'tapi', 'tpi' => 'tapi', 'aja' => 'saja',
        'apk' => 'aplikasi', 'apl' => 'aplikasi', 'blm' => 'belum', 'bs' => 'bisa', 'bsa' => 'bisa',
        'hp' => 'handphone', 'trs' => 'terus', 'dr' => 'dari', 'jd' => 'jadi',
        'sy' => 'saya', 'gw' => 'saya', 'gue' => 'saya', 'skrng' => 'sekarang',
    ];

    private const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'ini', 'itu', 'dengan', 'untuk', 'pada', 'adalah', 'saya',
        'aku', 'kami', 'kita', 'anda', 'nya', 'juga', 'sudah', 'saja', 'ada', 'akan', 'atau', 'karena',
        'jadi', 'tapi', 'tetapi', 'kalau', 'kalo', 'bisa', 'lagi', 'terus', 'sangat', 'banget', 'lebih',
        'masih', 'belum', 'mau', 'harus', 'sih', 'dong', 'deh', 'kok', 'ya', 'yah', 'loh', 'kan', 'pun',
        'dalam', 'oleh', 'seperti', 'setelah', 'saat', 'ketika', 'bagi', 'hanya', 'agar', 'supaya',
        'mohon', 'tolong', 'min', 'admin', 'aplikasi', 'samsat', 'kepri', 'esamsat',
        // sengaja TIDAK memasukkan 'tidak', karena penting untuk sentimen negatif
    ];

    private static $stemmer;
    private static array $stemCache = [];
    private static ?array $stopwordMap = null;

    private static function stemmer()
    {
        return self::$stemmer ??= (new \Sastrawi\Stemmer\StemmerFactory())->createStemmer();
    }

    private static function stemWord(string $w): string
    {
        return self::$stemCache[$w] ??= self::stemmer()->stem($w);
    }

    public static function tokens(?string $text): array
    {
        self::$stopwordMap ??= array_flip(self::STOPWORDS);

        $t = mb_strtolower($text ?? '');
        $t = preg_replace('/https?:\/\/\S+|www\.\S+/u', ' ', $t);   // URL
        $t = preg_replace('/[^a-z\s]/u', ' ', $t);                  // angka, emoji, simbol
        $t = preg_replace('/(.)\1{2,}/u', '$1', $t);                // "bagusss" → "bagus"

        $out = [];
        foreach (preg_split('/\s+/', $t, -1, PREG_SPLIT_NO_EMPTY) as $w) {
            $w = self::SLANG[$w] ?? $w;
            if (mb_strlen($w) < 3 || isset(self::$stopwordMap[$w])) {
                continue;
            }
            $out[] = self::stemWord($w);
        }

        return $out;
    }
}
