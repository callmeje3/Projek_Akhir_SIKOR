@extends('layouts.app')

@section('title', 'Masuk')

@push('guest-background')
    <div class="login-aurora -left-24 top-16 h-72 w-72 rounded-full bg-blue-300/40 blur-3xl"></div>
    <div class="login-aurora login-aurora--late -right-20 bottom-0 h-80 w-80 rounded-full bg-indigo-300/35 blur-3xl"></div>
    <div class="login-grid absolute inset-0"></div>
    <div class="login-halo absolute inset-0"></div>
    <canvas data-login-scene class="absolute inset-0 h-full w-full" aria-hidden="true"></canvas>
@endpush

@section('content')
    <section class="login-card relative isolate w-full overflow-hidden rounded-[1.75rem] border border-white/70 bg-white/80 p-6 shadow-[0_30px_90px_-30px_rgba(15,23,42,0.5)] ring-1 ring-slate-900/5 backdrop-blur-xl sm:p-8">
        <span class="pointer-events-none absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-blue-400/60 to-transparent"></span>
        <span class="pointer-events-none absolute -right-16 -top-20 h-44 w-44 rounded-full bg-sky-200/40 blur-3xl"></span>
        <span class="pointer-events-none absolute -bottom-24 -left-16 h-44 w-44 rounded-full bg-blue-200/30 blur-3xl"></span>

        <div class="relative">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-blue-600">Selamat datang</p>
                    <h1 class="mt-2 text-[1.65rem] font-extrabold leading-tight tracking-tight text-slate-900 sm:text-3xl">
                        Masuk ke SIKOR
                    </h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                        Gunakan akun pengurus organisasi Anda.
                    </p>
                </div>

                <span class="hidden h-11 w-11 shrink-0 place-items-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100 sm:grid" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3 5 6v5c0 4.5 3 8.3 7 10 4-1.7 7-5.5 7-10V6l-7-3Z"/>
                        <path d="m9.5 12 1.8 1.8 3.7-3.6"/>
                    </svg>
                </span>
            </div>

            <form method="POST" action="{{ route('login.store') }}" data-loading class="mt-7 space-y-5">
                @csrf

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                    <div class="group relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 transition duration-200 group-focus-within:text-blue-500" aria-hidden="true">
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.25 6.75A2.25 2.25 0 0 1 4.5 4.5h15a2.25 2.25 0 0 1 2.25 2.25v10.5A2.25 2.25 0 0 1 19.5 19.5h-15A2.25 2.25 0 0 1 2.25 17.25V6.75Z"/>
                                <path d="m3 7 9 6 9-6"/>
                            </svg>
                        </span>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            placeholder="nama@organisasi.id"
                            required
                            autofocus
                            class="w-full rounded-xl border bg-white/85 py-3 pl-11 pr-4 text-sm text-slate-900 shadow-sm outline-none transition duration-200 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 @error('email') border-red-300 focus:border-red-400 focus:ring-red-500/10 @else border-slate-200 hover:border-slate-300 focus:border-blue-500 focus:ring-blue-500/10 @enderror"
                        >
                    </div>
                    @error('email')
                        <span class="mt-1.5 block text-xs font-medium text-red-600">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Kata sandi</label>
                    <div class="group relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 transition duration-200 group-focus-within:text-blue-500" aria-hidden="true">
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6.75 10.5V8.25a5.25 5.25 0 0 1 10.5 0v2.25"/>
                                <path d="M5.25 10.5h13.5a1.5 1.5 0 0 1 1.5 1.5v7.5a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5V12a1.5 1.5 0 0 1 1.5-1.5Z"/>
                            </svg>
                        </span>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            required
                            class="w-full rounded-xl border bg-white/85 py-3 pl-11 pr-12 text-sm text-slate-900 shadow-sm outline-none transition duration-200 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 @error('password') border-red-300 focus:border-red-400 focus:ring-red-500/10 @else border-slate-200 hover:border-slate-300 focus:border-blue-500 focus:ring-blue-500/10 @enderror"
                        >
                        <button
                            type="button"
                            id="toggle-password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                            class="absolute right-2 top-1/2 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition duration-200 hover:bg-blue-50 hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400/40"
                        >
                            <svg id="password-eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z"/>
                                <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                            <svg id="password-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none">
                                <path d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <span class="mt-1.5 block text-xs font-medium text-red-600">{{ $message }}</span>
                    @enderror
                </div>

                <label class="group inline-flex cursor-pointer select-none items-center gap-2.5 text-sm text-slate-600">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="h-4 w-4 rounded border-slate-300 bg-white text-blue-600 accent-blue-600 shadow-sm transition focus:ring-2 focus:ring-blue-500/30 focus:ring-offset-0"
                    >
                    <span class="transition duration-200 group-hover:text-slate-900">Ingat saya</span>
                </label>

                <button
                    type="submit"
                    class="group relative inline-flex w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-blue-600 via-blue-600 to-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-[0_14px_30px_-14px_rgba(37,99,235,0.85)] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_18px_36px_-14px_rgba(37,99,235,0.95)] focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-500/30 active:translate-y-0 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/10 to-transparent opacity-0 transition duration-200 group-hover:opacity-100"></span>
                    <span class="relative">Masuk</span>
                    <svg class="relative h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="m13 6 6 6-6 6"/>
                    </svg>
                </button>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const input = document.getElementById('password');
            const toggle = document.getElementById('toggle-password');
            const eyeOpen = document.getElementById('password-eye-open');
            const eyeOff = document.getElementById('password-eye-off');

            if (!input || !toggle || !eyeOpen || !eyeOff) {
                return;
            }

            toggle.addEventListener('click', function () {
                const isHidden = input.type === 'password';

                input.type = isHidden ? 'text' : 'password';
                toggle.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                toggle.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                eyeOpen.style.display = isHidden ? 'none' : '';
                eyeOff.style.display = isHidden ? '' : 'none';
                input.focus();
            });
        })();
    </script>
@endpush
