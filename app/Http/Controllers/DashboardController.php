<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    private function data(): array
    {
        $done = Review::where('status', 'done');
        $dist = (clone $done)->selectRaw('label, count(*) c')->groupBy('label')->pluck('c', 'label');

        // Tren per tahun: tahun ulasan asli (reviewed_at), jatuh ke created_at bila kosong
        $rows = (clone $done)
            ->selectRaw('year(coalesce(reviewed_at, created_at)) y, label, count(*) c')
            ->groupBy('y', 'label')->get();

        $years = $rows->pluck('y')->unique()->sort()->values();
        $years = $years->isEmpty() ? collect([now()->year]) : collect(range($years->first(), $years->last()));
        $series = fn ($l) => $years->map(
            fn ($y) => (int) ($rows->first(fn ($r) => $r->y == $y && $r->label == $l)->c ?? 0)
        )->all();

        return [
            'total'  => (clone $done)->count(),
            'rating' => number_format((float) Review::where('status', 'done')->whereNotNull('rating')->avg('rating'), 1, ',', '.'),
            'dist'   => ['positif' => $dist['positif'] ?? 0, 'netral' => $dist['netral'] ?? 0, 'negatif' => $dist['negatif'] ?? 0],
            'years'  => $years->all(),
            'pos'    => $series('positif'),
            'neg'    => $series('negatif'),
            'net'    => $series('netral'),
        ];
    }

    public function index()
    {
        return view('dashboard', $this->data());
    }

    // Ekspor PDF (composer require barryvdh/laravel-dompdf)
    public function export()
    {
        return Pdf::loadView('exports.hasil', $this->data() + ['tanggal' => now()->locale('id')->translatedFormat('d F Y')])
                    ->download('hasil-analisis-sentimen.pdf');
    }
}
