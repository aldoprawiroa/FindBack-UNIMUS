<!DOCTYPE html>
<html lang="id">

<head>
    {{-- Metadata --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- Page Title --}}
    <title>@yield('title', 'FindBack - UNIMUS')</title>

    {{-- Application Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen flex-col bg-background">

    {{-- HEADER --}}
    <header class="sticky top-0 z-50 bg-secondary text-white shadow-md">

        <nav class="fb-container" aria-label="Navigasi utama">

            <div class="flex min-h-20 items-center justify-between gap-4">

                {{-- Logo FindBack --}}
                <a href="{{ url('/') }}"
                   class="flex shrink-0 items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center
                                rounded-xl bg-primary shadow-sm">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-6 w-6"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2"
                             aria-hidden="true">

                            <circle cx="11" cy="11" r="7" />

                            <path stroke-linecap="round"
                                  d="m16 16 5 5" />

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="m8 11 2 2 4-4" />

                        </svg>

                    </div>

                    <div>
                        <span class="block text-xl font-bold tracking-tight">
                            Find<span class="text-accent">Back</span>
                        </span>

                        <span class="block text-xs font-medium tracking-widest
                                     text-slate-300">
                            UNIMUS
                        </span>
                    </div>

                </a>

                {{-- User Information --}}
                @auth
                    <div class="flex min-w-0 items-center gap-4">

                        <div class="hidden min-w-0 text-right sm:block">

                            <p class="truncate text-sm font-semibold">
                                {{ auth()->user()->name }}
                            </p>

                            <p class="text-xs text-slate-300">
                                ({{ auth()->user()->roleLabel() }})
                            </p>

                            @if (auth()->user()->securityPost)
                                <div class="mt-1 text-xs text-sky-300">
                                    <span class="user-security-post">[{{ auth()->user()->securityPost->name }}@if (! auth()->user()->hasActiveSecurityPost()) (Nonaktif)@endif]</span>
                                </div>
                            @endif

                        </div>

                        {{-- Logout --}}
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button type="submit"
                                    class="rounded-lg border border-slate-600
                                           px-4 py-2 text-sm font-medium
                                           text-white transition-colors
                                           hover:border-red-500 hover:bg-red-600">

                                Keluar

                            </button>

                        </form>

                    </div>
                @endauth

            </div>

            {{-- Navigation Menu --}}
            @auth
                <div class="border-t border-slate-700">

                    <div class="flex gap-2 overflow-x-auto py-3 text-sm
                                font-medium whitespace-nowrap">

                        {{-- Katalog --}}
                        <a href="{{ route('catalog.index') }}"
                           class="rounded-lg px-4 py-2 transition-colors
                           {{ request()->routeIs('catalog.*')
                                ? 'bg-primary text-white'
                                : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">

                            Katalog

                        </a>

                        {{-- Menu Pengembalian --}}
                        @if (auth()->user()->canManageReturns())

                            <a href="{{ route('returns.create') }}"
                               class="rounded-lg px-4 py-2 transition-colors
                               {{ request()->routeIs('returns.create')
                                    ? 'bg-primary text-white'
                                    : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">

                                Form Pengembalian

                            </a>

                            <a href="{{ route('returns.index') }}"
                               class="rounded-lg px-4 py-2 transition-colors
                               {{ request()->routeIs('returns.index')
                                    ? 'bg-primary text-white'
                                    : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">

                                Riwayat Pengembalian

                            </a>

                        @endif

                        {{-- Menu Administrator --}}
                        @if (auth()->user()->isAdmin())

                            <a href="{{ route('admin.post-assignments.index') }}"
                               class="rounded-lg px-4 py-2 transition-colors
                               {{ request()->routeIs('admin.post-assignments.*')
                                    ? 'bg-primary text-white'
                                    : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">

                                Penugasan Pos

                            </a>

                            <a href="{{ route('admin.categories.index') }}"
                               class="rounded-lg px-4 py-2 transition-colors
                               {{ request()->routeIs('admin.categories.*')
                                    ? 'bg-primary text-white'
                                    : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">

                                Kelola Kategori

                            </a>

                            <a href="{{ route('admin.posts.index') }}"
                               class="rounded-lg px-4 py-2 transition-colors
                               {{ request()->routeIs('admin.posts.*')
                                    ? 'bg-primary text-white'
                                    : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">

                                Kelola Pos Keamanan

                            </a>

                        @endif

                    </div>

                </div>
            @endauth

        </nav>

    </header>

    {{-- MAIN CONTENT --}}
    <main class="fb-container flex-1 py-8 lg:py-10">

        @yield('content')

    </main>

    {{-- FOOTER --}}
    <footer class="mt-auto border-t border-slate-200 bg-white">

        <div class="fb-container py-8">

            <div class="flex flex-col items-center justify-between
                        gap-4 text-center md:flex-row md:text-left">

                <div>

                    <p class="text-lg font-bold text-secondary">
                        Find<span class="text-primary">Back</span>
                        UNIMUS
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        Sistem Informasi Barang Temuan Kampus
                    </p>

                </div>

                <div class="text-sm text-slate-500">

                    <p>
                        Universitas Muhammadiyah Semarang
                    </p>

                    <p class="mt-1">
                        &copy; {{ date('Y') }} FindBack - UNIMUS.
                        All rights reserved.
                    </p>

                </div>

            </div>

        </div>

    </footer>

</body>

</html>