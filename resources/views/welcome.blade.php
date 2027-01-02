@extends('layouts.app')

@section('title', 'FindBack UNIMUS | Barang Temuan Kampus')

@section('content')
    <section aria-labelledby="judul-beranda"
        class="grid items-center overflow-hidden rounded-3xl bg-blue-50 px-6 py-9 sm:px-10 lg:grid-cols-[1.1fr_1fr] lg:gap-6 lg:px-14 lg:py-12">

        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-blue-800">
                Barang Temuan &middot; UNIMUS
            </p>
            <h1 id="judul-beranda" class="mt-5 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                Ada barang yang
                <span class="block text-blue-700">tertinggal?</span>
            </h1>
            <p class="mt-5 max-w-lg text-base leading-7 text-slate-700 sm:text-lg">
                Cari barangmu di katalog temuan kampus, cocokkan cirinya, lalu cek pos keamanan tempat mengambilnya.
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                @auth
                    <a href="{{ route('catalog.index') }}" class="fb-btn-primary">
                        Jelajahi Katalog Barang
                        <span aria-hidden="true" class="ml-1">&rarr;</span>
                    </a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="fb-btn-primary">
                            Masuk untuk melihat katalog
                            <span aria-hidden="true" class="ml-1">&rarr;</span>
                        </a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="fb-btn-secondary">Daftar</a>
                    @endif
                @endauth
                <a href="#cara-kerja" class="rounded-lg px-3 py-3 text-sm font-semibold text-blue-800 hover:underline">
                    Cara kerja <span aria-hidden="true">&darr;</span>
                </a>
            </div>
        </div>

        {{-- Ilustrasi dekoratif. Tidak memakai foto barang dari inventaris. --}}
        <svg viewBox="0 0 460 340" aria-hidden="true" focusable="false"
            class="mx-auto mt-6 w-full max-w-xs lg:mt-0 lg:max-w-lg" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="warna-tas" x2=".9" y2="1">
                    <stop stop-color="#60a5fa"/>
                    <stop offset="1" stop-color="#1d4ed8"/>
                </linearGradient>
            </defs>
            <circle cx="227" cy="166" r="148" fill="#dbeafe"/>
            <ellipse cx="236" cy="302" rx="173" ry="16" fill="#bfdbfe"/>
            <path d="M57 173C-12 44 176 138 327 35S494 219 347 255" fill="none"
                stroke="#60a5fa" stroke-width="3" stroke-dasharray="6 10" stroke-linecap="round"/>
            <g stroke="#172554" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
                <g transform="rotate(-7 204 175)">
                    <rect x="164" y="36" width="66" height="54" rx="23" fill="#93c5fd"/>
                    <rect x="100" y="61" width="201" height="235" rx="76" fill="#1e40af"/>
                    <path d="M92 154Q92 65 184 65Q277 65 277 154V264Q277 297 244 297H125Q92 297 92 264Z" fill="url(#warna-tas)"/>
                    <path d="M115 150Q121 88 184 88Q243 88 253 148" fill="none"/>
                    <path d="M120 130V149" stroke="#fde68a" stroke-width="9"/>
                    <rect x="113" y="178" width="143" height="94" rx="24" fill="#93c5fd"/>
                    <path d="M115 205H252M145 206V221"/>
                    <path d="M184 111L208 135L184 159L160 135Z" fill="#fcd34d"/>
                    <path d="M178 132L184 138M185 125L191 131" stroke-width="4"/>
                </g>
                <g transform="rotate(13 348 85)">
                    <path d="M348 129Q310 90 310 68A38 38 0 0 1 386 68Q386 90 348 129Z" fill="#fbbf24"/>
                    <circle cx="348" cy="68" r="13" fill="#fffbeb"/>
                </g>
                <path d="M349 239L406 292" stroke-width="32"/>
                <path d="M349 239L406 292" stroke="#fbbf24" stroke-width="19"/>
                <circle cx="302" cy="198" r="74" fill="#fff"/>
                <circle cx="302" cy="198" r="60" fill="#bae6fd"/>
                <path d="M258 185Q265 161 288 156" stroke="white" fill="none"/>
                <path d="M275 197L294 216L332 177" fill="none" stroke="#1d4ed8" stroke-width="12"/>
            </g>
            <path d="M55 195V225M40 210H70M409 119V139M399 129H419" stroke="#2563eb" stroke-width="6" stroke-linecap="round"/>
        </svg>
    </section>

    <section id="cara-kerja" aria-labelledby="judul-langkah" class="mt-12 scroll-mt-56">
        <h2 id="judul-langkah" class="fb-page-title">Cara mengambil barangmu</h2>
        <ol class="mt-6 grid gap-5 md:grid-cols-3">
            @foreach ([
                ['Cari di katalog', 'Masuk dengan akun kampus. Ketik nama barang atau pilih kategori untuk mempersempit pencarian.'],
                ['Cocokkan cirinya', 'Buka detail barang. Bandingkan deskripsi dan waktu penemuan dengan saat kamu kehilangan barang.'],
                ['Datangi pos keamanan', 'Catat lokasi pos yang tertera. Tunjukkan detail barang dan siapkan bukti kepemilikan untuk diperiksa petugas.'],
            ] as [$judul, $isi])
                <li>
                    <x-card class="h-full">
                        <span aria-hidden="true" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 font-bold text-blue-700">
                            0{{ $loop->iteration }}
                        </span>
                        <h3 class="mt-4 text-lg font-semibold text-slate-900">{{ $judul }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $isi }}</p>
                    </x-card>
                </li>
            @endforeach
        </ol>
    </section>

    <aside class="mt-6 rounded-2xl bg-slate-900 px-6 py-5 text-white">
        <h2 class="font-semibold text-sky-300">Menemukan barang di kampus?</h2>
        <p class="mt-1 text-sm leading-6 text-slate-100">
            Serahkan ke pos keamanan terdekat. Beri tahu petugas kapan dan di mana kamu menemukannya.
        </p>
    </aside>
@endsection
