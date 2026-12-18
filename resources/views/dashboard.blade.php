@extends('layouts.sidebar')
@section('title', 'Dashboard')
@section('content')
    @php
        $pct = fn($n) => $total ? round(($n / $total) * 100, 1) : 0;
        $ratingNum = (float) $rating;
        $stars = max(0, min(100, ($ratingNum / 5) * 100));
        $items = [
            ['label' => 'Positif', 'key' => 'positif', 'color' => '#3ddc3d'],
            ['label' => 'Netral', 'key' => 'netral', 'color' => '#b0b0b0'],
            ['label' => 'Negatif', 'key' => 'negatif', 'color' => '#e03b3b'],
        ];
    @endphp

    {{-- Header --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold text-[#14233b]">Dashboard</h1>
            <p class="mt-1 text-base text-[#14233b]/70">Ringkasan sentimen ulasan aplikasi eSamsat Kepri di Play Store.</p>
        </div>
        <a href="{{ route('dashboard.export') }}"
            class="group inline-flex items-center gap-2 rounded-full bg-[#14233b] px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#14233b]/20 transition hover:bg-[#1d3557] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#8fb8e8] focus-visible:ring-offset-2">
            <svg class="h-4 w-4 transition group-hover:translate-y-0.5" viewBox="0 0 24 24" fill="currentColor"
                aria-hidden="true">
                <path d="M12 16l-5-5h3V4h4v7h3l-5 5zM5 18h14v2H5v-2z" />
            </svg>
            Unduh Hasil Analisis
        </a>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Total ulasan --}}
        <div class="relative overflow-hidden rounded-2xl bg-[#8fb8e8] p-5 shadow-sm">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/20"></div>
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/70 text-[#14233b]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M4 4h16a2 2 0 012 2v10a2 2 0 01-2 2H8l-4 4V6a2 2 0 012-2z" />
                    </svg>
                </span>
                <span class="text-xl font-medium text-[#14233b]/80">Total Ulasan</span>
            </div>
            <div class="mt-4 text-5xl font-bold tracking-tight text-[#14233b]">{{ number_format($total, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xl text-[#14233b]/70">ulasan sudah dianalisis</div>
        </div>

        {{-- Rating --}}
        <div class="relative overflow-hidden rounded-2xl bg-[#8fb8e8] p-5 shadow-sm">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/20"></div>
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/70 text-[#14233b]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1L12 2z" />
                    </svg>
                </span>
                <span class="text-xl font-medium text-[#14233b]/80">Rating Rata-rata</span>
            </div>
            <div class="mt-4 flex items-baseline gap-1">
                <span class="text-5xl font-bold tracking-tight text-[#14233b]">{{ $rating }}</span>
                <span class="text-xl text-[#14233b]/70">/ 5</span>
            </div>
            <div class="relative mt-2 inline-block text-2xl leading-none" role="img"
                aria-label="Rating {{ $rating }} dari 5">
                <span class="text-white/70">★★★★★</span>
                <span class="absolute left-0 top-0 overflow-hidden whitespace-nowrap text-[#14233b]"
                    style="width: {{ $stars }}%">★★★★★</span>
            </div>
        </div>

        {{-- Ringkasan persentase --}}
        <div class="rounded-2xl bg-[#dcebff] p-5 shadow-sm">
            <div class="mb-3 text-sm font-medium text-[#14233b]/80">Komposisi Sentimen</div>
            @if ($total)
                <div class="flex h-3 w-full overflow-hidden rounded-full bg-white">
                    @foreach ($items as $it)
                        <div style="width: {{ $pct($dist[$it['key']]) }}%; background: {{ $it['color'] }}"
                            title="{{ $it['label'] }} {{ $pct($dist[$it['key']]) }}%"></div>
                    @endforeach
                </div>
                <ul class="mt-4 space-y-2 text-sm text-[#14233b]">
                    @foreach ($items as $it)
                        <li class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full"
                                    style="background: {{ $it['color'] }}"></span>{{ $it['label'] }}
                            </span>
                            <span class="font-semibold">{{ $pct($dist[$it['key']]) }}%</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="py-6 text-center text-sm text-[#14233b]/60">Belum ada data.</p>
            @endif
        </div>

        {{-- Distribusi Sentimen --}}
        <section class="rounded-2xl bg-[#8fb8e8] p-5 shadow-sm lg:col-span-2">
            <h2 class="mb-4 text-lg font-semibold text-[#14233b]">Distribusi Sentimen</h2>
            @if ($total)
                <div class="flex flex-wrap items-center justify-center gap-10 rounded-xl bg-white/90 p-6">
                    <div class="relative h-48 w-48">
                        <canvas id="pie" role="img" aria-label="Diagram donat distribusi sentimen"></canvas>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-3xl font-bold text-[#14233b]">{{ number_format($total, 0, ',', '.') }}</span>
                            <span class="text-sm text-[#14233b]/60">ulasan</span>
                        </div>
                    </div>
                    <ul class="min-w-[180px] space-y-3 text-sm text-[#14233b]">
                        @foreach ($items as $it)
                            <li>
                                <div class="mb-1 flex items-center justify-between gap-6">
                                    <span class="flex items-center gap-2 font-medium">
                                        <span class="h-2.5 w-2.5 rounded-full"
                                            style="background: {{ $it['color'] }}"></span>{{ $it['label'] }}
                                    </span>
                                    <span class="tabular-nums">{{ number_format($dist[$it['key']], 0, ',', '.') }}</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#dcebff]">
                                    <div class="h-full rounded-full"
                                        style="width: {{ $pct($dist[$it['key']]) }}%; background: {{ $it['color'] }}"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <p class="rounded-xl bg-[#dcebff] py-14 text-center text-sm text-[#14233b]">
                    Belum ada hasil analisis. Jalankan analisis terlebih dahulu.
                </p>
            @endif
        </section>

        {{-- Tren --}}
        <section class="rounded-2xl bg-[#8fb8e8] p-5 shadow-sm lg:col-span-3">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold text-[#14233b]">Tren Sentimen per Tahun</h2>
                <div class="flex items-center gap-4 text-sm text-[#14233b]">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#3ddc3d]"></span>Positif</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#e03b3b]"></span>Negatif</span>
                </div>
            </div>
            <div class="h-64 rounded-xl bg-white/90 p-4">
                <canvas id="line" role="img"
                    aria-label="Grafik garis tren sentimen positif dan negatif per tahun"></canvas>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const d = @json($dist);
        const tooltipStyle = {
            backgroundColor: '#14233b',
            titleColor: '#fff',
            bodyColor: '#dcebff',
            padding: 12,
            titleFont: { size: 14 },
            bodyFont: { size: 13 },
            cornerRadius: 8,
            boxPadding: 4
        };

        if (document.getElementById('pie')) {
            new Chart(document.getElementById('pie'), {
                type: 'doughnut',
                data: {
                    labels: ['Positif', 'Netral', 'Negatif'],
                    datasets: [{
                        data: [d.positif, d.netral, d.negatif],
                        backgroundColor: ['#3ddc3d', '#b0b0b0', '#e03b3b'],
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 6
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { display: false }, tooltip: tooltipStyle }
                }
            });
        }

        const lineCtx = document.getElementById('line');
        const gradient = (color) => {
            const g = lineCtx.getContext('2d').createLinearGradient(0, 0, 0, 240);
            g.addColorStop(0, color + '55');
            g.addColorStop(1, color + '00');
            return g;
        };

        new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: @json($years),
                datasets: [{
                        label: 'Positif',
                        data: @json($pos),
                        borderColor: '#3ddc3d',
                        backgroundColor: gradient('#3ddc3d'),
                        fill: true,
                        tension: .35,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#3ddc3d',
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Negatif',
                        data: @json($neg),
                        borderColor: '#e03b3b',
                        backgroundColor: gradient('#e03b3b'),
                        fill: true,
                        tension: .35,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#e03b3b',
                        pointBorderWidth: 2
                    }
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: tooltipStyle },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: '#14233b', font: { size: 13 } } },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        ticks: { color: '#14233b99', font: { size: 12 }, maxTicksLimit: 5 },
                        grid: { color: '#dcebff' }
                    }
                }
            }
        });
    </script>
@endpush
