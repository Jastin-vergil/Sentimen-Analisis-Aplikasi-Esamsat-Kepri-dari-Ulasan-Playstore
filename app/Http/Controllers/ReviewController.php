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

}