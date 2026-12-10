<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIKOR') · SIKOR</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @endif
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @if (auth()->check())
        <a
            href="#main-content"
            class="sr-only z-[70] rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4"
        >
            Lewati ke konten
        </a>

        <div class="flex min-h-screen">
            <x-sidebar />

            <div class="flex min-w-0 flex-1 flex-col">
                <x-navbar :title="trim($__env->yieldContent('title')) ?: 'Dashboard'" />

                <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6">
                    @include('layouts.messages')
                    @yield('content')
                </main>

                <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-400 sm:px-6">
                    SIKOR TEAM &copy; {{ date('Y') }}.
                    <b class="font-semibold text-slate-500">Difak juhaidi, Ermawati, Gusmila Azzhara, Habibi</b>
                </footer>
            </div>
        </div>

        <div data-sidebar-overlay class="fixed inset-0 z-30 hidden bg-slate-900/50 backdrop-blur-sm lg:hidden"></div>
    @else
        <div class="flex min-h-screen flex-col">
            <main class="flex flex-1 items-center justify-center px-4 py-10">
                <div class="w-full max-w-md">
                    <a href="{{ route('login') }}" class="mb-6 flex items-center justify-center gap-3 no-underline hover:no-underline">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-blue-600 text-sm font-extrabold text-white">SI</span>
                        <span class="text-2xl font-extrabold tracking-[0.18em] text-slate-900">SIKOR</span>
                    </a>

                    @include('layouts.messages')
                    @yield('content')
                </div>
            </main>

            <footer class="relative border-t border-slate-200/80 bg-white/80 px-4 py-5 text-center backdrop-blur sm:px-6">
                <span class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-blue-500/50 to-transparent"></span>
                <p class="text-xs text-slate-400">
                    SIKOR TEAM &copy; {{ date('Y') }}.
                    <span class="font-semibold text-slate-500">Difak juhaidi, Ermawati, Gusmila Azzhara, Habibi</span>
                </p>
            </footer>
        </div>
    @endif

    @stack('scripts')
</body>
</html>
