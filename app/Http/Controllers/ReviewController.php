<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ReviewController extends Controller
{
    private const MODELS = ['svm' => 'SVM'];

    private const API = 'http://127.0.0.1:8001';

    private const USE_GATE = false;

    private const MARGIN_THRESHOLD = 0.25; // hanya aktif jika USE_GATE = true

    private function computeConfidence(array $item): ?float
    {
        $scores = $item['scores'] ?? null;
        if (is_array($scores) && count($scores) >= 2) {
            $values = array_map('floatval', array_values($scores));
            $max = max($values);
            $exps = array_map(static fn (float $v): float => exp($v - $max), $values);
            $sum = array_sum($exps);

            if ($sum > 0) {
                return round((max($exps) / $sum) * 100, 2);
            }
        }

        if (isset($item['confidence']) && is_numeric($item['confidence'])) {
            return round(min(100.0, max(0.0, (float) $item['confidence'])), 2);
        }

        return null;
    }

    private function predictBatch(array $texts): array
    {
        $res = Http::timeout(120)->post(self::API.'/predict', [
            'texts' => $texts,
            'use_gate' => self::USE_GATE,
            'margin_threshold' => self::MARGIN_THRESHOLD,
            'neutral_max_score' => 0.0,
            'lowercase' => true,
        ]);

        if ($res->failed()) {
            throw new \RuntimeException('API Python gagal merespons');
        }

        $details = $res->json('details');
        if (! is_array($details) || count($details) !== count($texts)) {
            throw new \RuntimeException('Format respon API Python tidak valid');
        }

        return array_map(function (array $item): array {
            $label = strtolower(trim((string) ($item['label'] ?? 'netral')));

            return [
                'label' => in_array($label, ['positif', 'netral', 'negatif'], true) ? $label : 'netral',
                'confidence' => $this->computeConfidence($item),
                'clean_text' => isset($item['clean_text']) ? trim((string) $item['clean_text']) : null,
            ];
        }, $details);
    }

    public function analisis_ulasan()
    {
        return view('analysis.analisis_ulasan', ['models' => self::MODELS]);
    }

    // Analisis satu ulasan (langsung dapat hasil dari API Python, TIDAK disimpan)
    public function store(Request $request)
    {
        $d = $request->validate([
            'text' => 'required|string|min:5|max:2000',
            'model' => 'required|in:'.implode(',', array_keys(self::MODELS)),
        ]);

        try {
            $pred = $this->predictBatch([$d['text']])[0];
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'API Python belum berjalan atau gagal merespons.',
            ], 502);
        }

        return response()->json([
            'label' => $pred['label'],
            'confidence' => $pred['confidence'],
            'clean_text' => $pred['clean_text'],
        ]);
    }

    // Unggah CSV (header: ulasan, rating, tanggal), tiap ulasan langsung diprediksi
    public function uploadCsv(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
            'model' => 'required|in:'.implode(',', array_keys(self::MODELS)),
        ]);
        set_time_limit(0);

        $fh = fopen($request->file('file')->getRealPath(), 'r');
        $first = fgets($fh);
        rewind($fh);
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $header = array_map(
            static fn ($h) => strtolower(trim((string) $h, "\xEF\xBB\xBF \t\n\r\"")),
            fgetcsv($fh, 0, $sep) ?: []
        );
        $col = static fn (array $names) => collect($names)
            ->map(static fn ($n) => array_search($n, $header, true))
            ->first(static fn ($i) => $i !== false);

        $iText = $col(['ulasan', 'text', 'content']);
        if ($iText === null) {
            fclose($fh);

            return response()->json([
                'message' => 'Kolom ulasan tidak ditemukan. Kolom terbaca: '.implode(', ', $header),
            ], 422);
        }
        $iRate = $col(['rating', 'score']);
        $iDate = $col(['tanggal', 'at']);

        $items = [];
        while (($r = fgetcsv($fh, 0, $sep)) !== false && count($items) < 1000) {
            $text = trim((string) ($r[$iText] ?? ''));
            if (mb_strlen($text) < 5) {
                continue;
            }
            $date = $iDate !== null && ! empty($r[$iDate]) ? date_create((string) $r[$iDate]) : false;
            $items[] = [
                'text' => mb_substr($text, 0, 2000),
                'rating' => $iRate !== null && is_numeric($r[$iRate] ?? null) ? min(5, max(1, (int) $r[$iRate])) : null,
                'reviewed_at' => $date ? $date->format('Y-m-d H:i:s') : null,
            ];
        }
        fclose($fh);

        if (! $items) {
            return response()->json(['message' => 'Tidak ada ulasan yang bisa dibaca dari file.'], 422);
        }

        $now = now();
        try {
            DB::transaction(function () use ($items, $request, $now) {
                foreach (array_chunk($items, 50) as $chunk) {
                    $preds = $this->predictBatch(array_column($chunk, 'text'));
                    $rows = [];
                    foreach ($chunk as $i => $it) {
                        $rows[] = $it + [
                            'user_id' => $request->user()->id,
                            'model' => $request->model,
                            'label' => $preds[$i]['label'] ?? 'netral',
                            'confidence' => $preds[$i]['confidence'] ?? null,
                            'clean_text' => $preds[$i]['clean_text'] ?? null,
                            'status' => 'done',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    Review::insert($rows);
                }
            });
        } catch (\Throwable $e) {
            return response()->json(['message' => 'API Python belum berjalan atau gagal merespons.'], 502);
        }

        return response()->json(['count' => count($items)]);
    }

    public function list_ulasan(Request $request)
    {
        $reviews = Review::where('status', 'done')
            ->when($request->q, static fn ($q, $s) => $q->where('text', 'like', "%{$s}%"))
            ->when(in_array($request->label, ['positif', 'netral', 'negatif'], true), static fn ($q) => $q->where('label', $request->label))
            ->orderByRaw('coalesce(reviewed_at, created_at) desc')
            ->paginate(15)
            ->withQueryString();

        return view('analysis.list_ulasan', compact('reviews'));
    }
}
