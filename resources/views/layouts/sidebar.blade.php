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
    <header class="flex items-center gap-2 bg-[#5f7f9f] px-4 py-2 text-xl text-white">
        <i class="bi bi-bar-chart-fill text-[#7fc0ff]"></i>
        Sentimen Analisis E-Samsat Kepri
    </header>

    <div class="flex flex-col md:flex-row">
        <aside class="flex flex-col bg-[#3b4a5a] p-3 text-xl text-white md:min-h-[calc(100vh-36px)] md:w-48">

            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-2 rounded-md px-3 py-2 hover:bg-white/10 {{ request()->routeIs('dashboard') ? 'bg-[#5f86b3]' : '' }}">
                <i class="bi bi-bar-chart-fill"></i> Dashboard
            </a>

            <a href="{{ route('reviews') }}"
               class="flex items-center gap-2 rounded-md px-3 py-2 hover:bg-white/10 {{ request()->routeIs('reviews') ? 'bg-[#5f86b3]' : '' }}">
                <i class="bi bi-card-text"></i> Ulasan
            </a>

            <a href="{{ route('analysis') }}"
               class="flex items-center gap-2 rounded-md px-3 py-2 hover:bg-white/10 {{ request()->routeIs('analysis') ? 'bg-[#5f86b3]' : '' }}">
                <i class="bi bi-play-fill"></i> Analisis Data
            </a>

            <form method="POST" action="{{ route('logout') }}" class="mt-auto pt-4">
                @csrf
                <button class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left hover:bg-white/10">
                    <i class="bi bi-box-arrow-left"></i> Logout
                </button>
            </form>
        </aside>

        <main class="flex-1 p-6">
            @if (session('ok'))
                <div class="mb-4 rounded-lg bg-[#dcebff] px-4 py-3">{{ session('ok') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
@else
    @yield('content')
@endauth

@stack('scripts')
</body>
</html>
