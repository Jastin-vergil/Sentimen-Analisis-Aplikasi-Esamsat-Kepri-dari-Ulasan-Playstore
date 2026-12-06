<?php
namespace App\Http\Controllers;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller {
private const MODELS = ['svm' => 'SVM'];

public function analisis_ulasan()
{
    return view('analysis.analisis_ulasan', ['models' => self::MODELS]);
}

// Satu ulasan: simpan "pending", worker Python mengisi label + keyakinan
public function store(Request $request)
{
    $d = $request->validate([
        'text'  => 'required|string|min:5|max:2000',
        'model' => 'required|in:' . implode(',', array_keys(self::MODELS)),
    ]);

    $res = \Illuminate\Support\Facades\Http::timeout(15)
        ->post('http://127.0.0.1:8001/predict', ['text' => $d['text']]);

    if ($res->failed()) {
        return response()->json(['message' => 'API Python gagal merespons'], 502);
    }

    $pred = $res->json();
    $label = isset($pred['label']) ? strtolower(trim((string) $pred['label'])) : null;
    $conf = isset($pred['confidence']) && is_numeric($pred['confidence'])
        ? (float) $pred['confidence']
        : null;

    $review = Review::create([
        'user_id'    => $request->user()->id,
        'text'       => $d['text'],
        'model'      => $d['model'],
        'label'      => $label,
        'confidence' => $conf,
        'status'     => 'done',
    ]);

    return response()->json(['id' => $review->id]);
}

// FR-02: unggah CSV:
public function uploadCsv(Request $request)
{
    $request->validate([
        'file'  => 'required|file|mimes:csv,txt|max:2048',
        'model' => 'required|in:' . implode(',', array_keys(self::MODELS)),
    ]);

    $fh = fopen($request->file('file')->getRealPath(), 'r');
    $header = array_map(fn ($h) => strtolower(trim($h, "\xEF\xBB\xBF \t\n\r")), fgetcsv($fh) ?: []);
    $col = fn (array $names) => collect($names)->map(fn ($n) => array_search($n, $header))->first(fn ($i) => $i !== false);

    $iText = $col(['ulasan', 'text', 'content']);
    if ($iText === null) {
        return response()->json(['message' => 'Kolom ulasan tidak ditemukan. Gunakan header: ulasan, username, rating, tanggal.'], 422);
    }
    $iUser = $col(['username']); $iRate = $col(['rating', 'score']); $iDate = $col(['tanggal', 'at']);

    $rows = [];
    $now = now();
    while (($r = fgetcsv($fh)) !== false && count($rows) < 5000) {
        $text = trim($r[$iText] ?? '');
        if (mb_strlen($text) < 5) continue;
        $date = $iDate !== null && !empty($r[$iDate]) ? date_create($r[$iDate]) : false;
        $rows[] = [
            'user_id'     => $request->user()->id,
            'username'    => $iUser !== null ? mb_substr($r[$iUser] ?? '', 0, 100) ?: null : null,
            'text'        => mb_substr($text, 0, 2000),
            'rating'      => $iRate !== null && is_numeric($r[$iRate] ?? null) ? min(5, max(1, (int) $r[$iRate])) : null,
            'reviewed_at' => $date ? $date->format('Y-m-d H:i:s') : null,
            'model'       => $request->model,
            'status'      => 'pending',
            'created_at'  => $now, 'updated_at' => $now,
        ];
    }
    fclose($fh);

    foreach (array_chunk($rows, 500) as $chunk) Review::insert($chunk);

    return response()->json(['count' => count($rows)]);
}

    public function status(Review $review) {
        abort_unless($review->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        return response()->json($review->only('id', 'status', 'label', 'confidence'));
    }

    public function list_ulasan(Request $request)
{
    $reviews = Review::where('status', 'done')
        ->when($request->q, fn ($q, $s) => $q->where(
            fn ($w) => $w->where('text', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%")
        ))
        ->when(in_array($request->label, ['positif', 'netral', 'negatif']), fn ($q) => $q->where('label', $request->label))
        ->orderByRaw('coalesce(reviewed_at, created_at) desc')
        ->paginate(15)
        ->withQueryString();

    return view('analysis.list_ulasan', compact('reviews'));
}
}
