<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Analisis Sentimen</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; text-align: center; margin-bottom: 4px; }
        h2 { font-size: 14px; margin-top: 24px; }
        .sub { text-align: center; color: #666; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 6px 8px; text-align: center; }
        th { background: #eee; }
    </style>
</head>
<body>
    <h1>Laporan Hasil Analisis Sentimen</h1>
    <div class="sub">Dicetak: {{ $tanggal }}</div>

    <h2>Ringkasan</h2>
    <table>
        <tr><th>Total Ulasan Dianalisis</th><th>Rata-rata Rating</th></tr>
        <tr><td>{{ $total }}</td><td>{{ $total ? $rating : '-' }}</td></tr>
    </table>

    <h2>Distribusi Sentimen</h2>
    <table>
        <tr><th>Sentimen</th><th>Jumlah</th><th>Persentase</th></tr>
        @foreach ($dist as $label => $jumlah)
            <tr>
                <td>{{ ucfirst($label) }}</td>
                <td>{{ $jumlah }}</td>
                <td>{{ $total ? number_format($jumlah / $total * 100, 1, ',', '.') : 0 }}%</td>
            </tr>
        @endforeach
    </table>

    <h2>Tren per Tahun</h2>
    <table>
        <tr><th>Tahun</th><th>Positif</th><th>Netral</th><th>Negatif</th></tr>
        @foreach ($years as $i => $tahun)
            <tr>
                <td>{{ $tahun }}</td>
                <td>{{ $pos[$i] }}</td>
                <td>{{ $net[$i] }}</td>
                <td>{{ $neg[$i] }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>