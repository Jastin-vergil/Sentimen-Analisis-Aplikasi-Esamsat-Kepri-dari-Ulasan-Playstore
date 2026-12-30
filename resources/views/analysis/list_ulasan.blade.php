@extends('layouts.sidebar')
@section('title', 'Ulasan Pengguna')
@section('content')
    <h1 class="mb-4 text-xl font-bold">Ulasan Pengguna</h1>

    <form method="GET" action="{{ route('reviews') }}" class="mb-4 flex items-center gap-3">
        <div class="relative flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M15.5 14h-.8l-.3-.3A6.5 6.5 0 1 0 14 15.5l.3.3v.8l5 5 1.5-1.5-5-5zm-6 0a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9z" />
            </svg>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari username atau isi ulasan"
                aria-label="Cari ulasan"
                class="w-full rounded-full bg-white py-2 pl-9 pr-4 text-xs text-slate-900 placeholder:text-slate-500 focus:outline-2 focus:outline-[#3b4a5a]">
        </div>

        <details class="relative">
            <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-full bg-[#8fb8e8] px-5 py-2 text-l hover:brightness-110">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4-2v-4L3 5z" /></svg>
                Filter{{ request('label') ? ': ' . ucfirst(request('label')) : '' }}
            </summary>
            <div class="absolute right-0 z-10 mt-2 w-36 overflow-hidden rounded-lg bg-white text-xs text-slate-900 shadow-lg">
                @foreach ([null => 'Semua', 'positif' => 'Positif', 'netral' => 'Netral', 'negatif' => 'Negatif'] as $value => $text)
                    <a href="{{ route('reviews', array_filter(['q' => request('q'), 'label' => $value])) }}"
                        class="block px-4 py-2 hover:bg-slate-100 {{ request('label') == $value ? 'font-semibold' : '' }}">{{ $text }}</a>
                @endforeach
            </div>
        </details>
        @if (request('label'))<input type="hidden" name="label" value="{{ request('label') }}">@endif
    </form>

    <div class="space-y-3">
        @forelse ($reviews as $r)
            @php
                $badge = [
                    'positif' => 'bg-[#3ddc3d] border-[#1f9d1f]',
                    'netral'  => 'bg-[#d4d494] border-[#6f6f6f]',
                    'negatif' => 'bg-[#e03b3b] border-[#a31f1f]',
                ][$r->label] ?? 'bg-[#b0b0b0] border-[#6f6f6f]';
            @endphp
            <article class="rounded-2xl bg-[#8fb8e8] px-4 py-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="text-[12px] text-slate-700">
                        {{ ($r->reviewed_at ?? $r->created_at)->translatedFormat('d M Y') }}
                        @if ($r->username)<span class="opacity-80"> · {{ $r->username }}</span>@endif
                    </div>
                    <span class="rounded-full border px-3 py-0.5 text-[12px] font-semibold uppercase text-slate-900 {{ $badge }}">{{ $r->label }}</span>
                </div>
                <p class="mt-1 text-l text-slate-900">{{ $r->text }}</p>

                        @if ($r->clean_text)
                    <p class="mt-2 border-t border-slate-900/10 pt-2 text-sm text-slate-700">
                        <span class="font-semibold">Hasil preprocessing:</span> {{ $r->clean_text }}
                    </p>
                @endif
            </article>
        @empty
            <div class="rounded-2xl bg-[#8fb8e8] py-12 text-center text-sm">
                Tidak ada ulasan{{ request('q') || request('label') ? ' yang cocok dengan pencarian' : '' }}.
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $reviews->links() }}</div>
@endsection
