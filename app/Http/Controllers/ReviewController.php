<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ReviewController extends Controller
{
    private const MODELS = ['svm' => 'SVM'];
    private const API = 'http://127.0.0.1:5001';

    private function predictBatch(array $texts): array
    {
        $res = Http::timeout(120)->post(self::API . '/predict_batch', ['texts' => $texts]);
        if ($res->failed()) {
            throw new \RuntimeException('API Python gagal merespons');
        }

        $results = $res->json('results');
        if (!is_array($results) || count($results) !== count($texts)) {
            throw new \RuntimeException('Format respon API Python tidak valid');
        }

        return $results;
    }

    public function analisis_ulasan()
    {
        return view('analysis.analisis_ulasan', ['models' => self::MODELS]);
    }

    // Analisis satu ulasan (langsung dapat hasil dari API Python)
    public function store(Request $request)
    {
        $d = $request->validate([
            'text'  => 'required|string|min:5|max:2000',
            'model' => 'required|in:' . implode(',', array_keys(self::MODELS)),
        ]);

        try {
            $pred = $this->predictBatch([$d['text']])[0];
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'API Python belum berjalan atau gagal merespons.',
            ], 502);
        }

        $label = strtolower(trim((string) ($pred['label'] ?? 'netral')));
        $confidence = isset($pred['confidence']) && is_numeric($pred['confidence'])
            ? round((float) $pred['confidence'], 2)
            : null;

        $review = Review::create([
            'user_id'    => $request->user()->id,
            'text'       => $d['text'],
            'model'      => $d['model'],
            'label'      => $label,
            'confidence' => $confidence,
            'status'     => 'done',
        ]);

        return response()->json([
            'id'         => $review->id,
            'status'     => $review->status,
            'label'      => $review->label,
            'confidence' => $review->confidence,
        ]);
    }

    // Unggah CSV (header: ulasan, rating, tanggal), tiap ulasan langsung diprediksi
    public function uploadCsv(Request $request)
    {
        $request->validate([
            'file'  => 'required|file|mimes:csv,txt|max:2048',
            'model' => 'required|in:' . implode(',', array_keys(self::MODELS)),
        ]);
        set_time_limit(0);

        $fh = fopen($request->file('file')->getRealPath(), 'r');
        $first = fgets($fh);
        rewind($fh);
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $header = array_map(
            fn ($h) => strtolower(trim($h, "\xEF\xBB\xBF \t\n\r\"")),
            fgetcsv($fh, 0, $sep) ?: []
        );
        $col = fn (array $names) => collect($names)
            ->map(fn ($n) => array_search($n, $header))
            ->first(fn ($i) => $i !== false);

        $iText = $col(['ulasan', 'text', 'content']);
        if ($iText === null) {
            fclose($fh);
            return response()->json([
                'message' => 'Kolom ulasan tidak ditemukan. Kolom terbaca: ' . implode(', ', $header),
            ], 422);
        }
        $iRate = $col(['rating', 'score']);
        $iDate = $col(['tanggal', 'at']);

        $items = [];
        while (($r = fgetcsv($fh, 0, $sep)) !== false && count($items) < 1000) {
            $text = trim($r[$iText] ?? '');
            if (mb_strlen($text) < 5) continue;
            $date = $iDate !== null && !empty($r[$iDate]) ? date_create($r[$iDate]) : false;
            $items[] = [
                'text'        => mb_substr($text, 0, 2000),
                'rating'      => $iRate !== null && is_numeric($r[$iRate] ?? null) ? min(5, max(1, (int) $r[$iRate])) : null,
                'reviewed_at' => $date ? $date->format('Y-m-d H:i:s') : null,
            ];
        }
        fclose($fh);

        if (!$items) {
            return response()->json(['message' => 'Tidak ada ulasan yang bisa dibaca dari file.'], 422);
        }

        $now = now();
        try {
            foreach (array_chunk($items, 50) as $chunk) {
                $preds = $this->predictBatch(array_column($chunk, 'text'));
                $rows = [];
                foreach ($chunk as $i => $it) {
                    $lbl = strtolower(trim((string) ($preds[$i]['label'] ?? 'netral')));
                    $conf = isset($preds[$i]['confidence']) && is_numeric($preds[$i]['confidence'])
                        ? round((float) $preds[$i]['confidence'], 2)
                        : null;

                    $rows[] = $it + [
                        'user_id'    => $request->user()->id,
                        'model'      => $request->model,
                        'label'      => $lbl,
                        'confidence' => $conf,
                        'status'     => 'done',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                Review::insert($rows);
            }
        } catch (\Throwable $e) {
            return response()->json(['message' => 'API Python belum berjalan atau gagal merespons.'], 502);
        }

        return response()->json(['count' => count($items)]);
    }

    public function list_ulasan(Request $request)
    {
        $reviews = Review::where('status', 'done')
            ->when($request->q, fn ($q, $s) => $q->where('text', 'like', "%{$s}%"))
            ->when(in_array($request->label, ['positif', 'netral', 'negatif']), fn ($q) => $q->where('label', $request->label))
            ->orderByRaw('coalesce(reviewed_at, created_at) desc')
            ->paginate(15)
            ->withQueryString();

        return view('analysis.list_ulasan', compact('reviews'));
    }
}
