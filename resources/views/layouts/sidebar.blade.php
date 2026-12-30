<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sentimen Analisis E-Samsat Kepri')</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#bfdcff] text-[#14233b]">

@auth
    @php
        // [nama route, label, ikon]
        $menu = [
            ['dashboard', 'Dashboard', 'layout-dashboard'],
            ['analysis', 'Prediksi Sentimen', 'scan-text'],
            ['features', 'Analisis Fitur', 'sliders-horizontal'],
        ];
    @endphp

    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="flex shrink-0 flex-col gap-4 bg-gradient-to-b from-[#3b4a5a] to-[#14233b] p-4 text-white md:sticky md:top-0 md:h-screen md:w-64">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-[#5f86b3] text-xl shadow-lg">
                    <i class="bi bi-bar-chart-fill"></i>
                </span>
                <div class="leading-tight">
                    <p class="font-bold">E-Samsat Kepri</p>
                    <p class="text-xs text-[#8fb8e8]">Analisis Sentimen</p>
                </div>
            </div>

            <nav aria-label="Menu utama" class="flex gap-1 overflow-x-auto border-t border-white/10 pt-4 md:flex-col">
                @foreach ($menu as [$route, $label, $icon])
                    @if (Route::has($route))
                        @php $aktif = request()->routeIs($route); @endphp
                        <a href="{{ route($route) }}" @if ($aktif) aria-current="page" @endif
                           class="group flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ $aktif ? 'bg-[#8fb8e8] font-semibold text-[#14233b] shadow-md' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="{{ $icon }}" class="h-6 w-6 shrink-0 transition group-hover:scale-110"></i>
                            {{ $label }}
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="flex items-center gap-3 rounded-xl bg-white/10 p-3 md:mt-auto">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#dceaf9] font-bold text-[#14233b]">
                    {{ strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </span>
                <p class="min-w-0 flex-1 truncate text-sm">{{ auth()->user()->name ?? 'Pengguna' }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button title="Logout" aria-label="Logout" class="rounded-lg px-2 py-1 text-lg hover:bg-[#e03b3b]">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </aside>

        <main class="min-w-0 flex-1 p-6">
            @if (session('ok'))
                <div class="mb-4 flex items-center gap-2 rounded-xl bg-[#dcebff] px-4 py-3">
                    <i class="bi bi-check-circle-fill text-[#1f9d1f]"></i> {{ session('ok') }}
                </div>
            @endif
            @yield('content')
        </main>
    </div>
@else
    @yield('content')
@endauth

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>

@stack('scripts')
</body>
</html>
