@extends('layouts.sidebar')
@section('title', 'Dashboard')
@section('content')
    <h1 class="mb-4 text-xl font-bold">Dashboard</h1>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Distribusi Sentimen --}}
        <section class="rounded-lg bg-[#8fb8e8] p-4 lg:col-span-2">
            <h2 class="mb-2 text-xs font-semibold">Distribusi Sentimen</h2>
            @if ($total)
                <div class="flex flex-wrap items-center justify-center gap-10 py-2">
                    <div class="h-40 w-40">
                        <canvas id="pie" role="img" aria-label="Diagram lingkaran distribusi sentimen"></canvas>
                    </div>
                    <ul class="space-y-1.5 text-[11px]">
                        <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#3ddc3d]"></span>Positif</li>
                        <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#b0b0b0]"></span>Netral</li>
                        <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#e03b3b]"></span>Negatif</li>
                    </ul>
                </div>
            @else
                <p class="rounded-lg bg-[#dcebff] py-12 text-center text-sm">Belum ada hasil analisis.</p>
            @endif
        </section>

        {{-- Total ulasan & rating --}}
        <section class="grid content-start gap-4">
            <div class="rounded-lg bg-[#8fb8e8] p-4">
                <div class="mb-1 text-xs">Total Ulasan</div>
                <div class="rounded-full bg-white py-1.5 text-center text-2xl text-slate-900">{{ $total }}</div>
            </div>
            <div class="rounded-lg bg-[#8fb8e8] p-4">
                <div class="mb-1 text-xs">Rating Rata-rata</div>
                <div class="rounded-full bg-white py-1.5 text-center text-2xl text-slate-900">{{ $rating }}</div>
            </div>
        </section>

        {{-- Tren --}}
        <section class="rounded-lg bg-[#8fb8e8] p-4 lg:col-span-3">
            <h2 class="mb-2 text-xs font-semibold">Tren Sentimen per Tahun</h2>
            <div class="h-44 rounded bg-white p-2">
                <canvas id="line" role="img" aria-label="Grafik garis tren sentimen positif dan negatif per tahun"></canvas>
            </div>
        </section>
    </div>

    <a href="{{ route('dashboard.export') }}"
        class="mt-4 inline-flex w-52 flex-col items-center rounded-full bg-[#8fb8e8] px-6 py-2 text-xs hover:brightness-110">
        Unduh Hasil Analisis
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 16l-5-5h3V4h4v7h3l-5 5zM5 18h14v2H5v-2z" />
        </svg>
    </a>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const d = @json($dist);
        if (document.getElementById('pie')) {
            new Chart(document.getElementById('pie'), {
                type: 'pie',
                data: {
                    labels: ['Positif', 'Netral', 'Negatif'],
                    datasets: [{ data: [d.positif, d.netral, d.negatif], backgroundColor: ['#3ddc3d', '#b0b0b0', '#e03b3b'], borderWidth: 0 }]
                },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        }
        new Chart(document.getElementById('line'), {
            type: 'line',
            data: {
                labels: @json($years),
                datasets: [
                    { label: 'Positif', data: @json($pos), borderColor: '#3ddc3d', tension: .3, pointRadius: 0, borderWidth: 1.5 },
                    { label: 'Negatif', data: @json($neg), borderColor: '#e03b3b', tension: .3, pointRadius: 0, borderWidth: 1.5 }
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#14233b', font: { size: 10 } } },
                    y: { beginAtZero: true, ticks: { display: false }, grid: { color: '#e5e7eb' } }
                }
            }
        });
    </script>
@endpush
