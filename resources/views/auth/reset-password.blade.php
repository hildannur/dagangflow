<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Password - DagangFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAF7] text-slate-900">
    <div class="min-h-screen flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="w-12 h-12 rounded-full bg-emerald-500 text-white flex items-center justify-center mb-5">
                    <x-lucide-key-round class="w-6 h-6" />
                </div>

                <h1 class="text-2xl font-bold">Buat password baru</h1>

                <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                    Masukkan password baru untuk akun DagangFlow kamu. Password baru harus berbeda dari password sebelumnya.
                </p>

                @if ($errors->any())
                    <div
                        class="mt-5 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm font-semibold"
                        role="alert"
                        aria-live="polite"
                    >
                        {{ $errors->first() }}
                    </div>
                @endif

                @if (session('status'))
                    <div class="mt-5 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm font-semibold" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-4">
                    @csrf

                    <input type="hidden" name="token" value="{{ $token }}">

                    <div>
                        <label for="email" class="text-sm font-medium text-slate-700">Email akun</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email', $email) }}"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            class="mt-2 w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                            required
                        >
                    </div>

                    <div>
                        <label for="password" class="text-sm font-medium text-slate-700">Password baru</label>
                        <div class="relative mt-2">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                minlength="8"
                                class="w-full px-4 py-3 pr-12 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                required
                            >
                            <button
                                type="button"
                                class="absolute right-3 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                                data-password-toggle="password"
                                aria-label="Tampilkan password"
                                aria-pressed="false"
                                title="Tampilkan password"
                            >
                                <svg data-eye-open xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-5 h-5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg data-eye-closed xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-5 h-5 hidden" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.59a2 2 0 0 0 2.83 2.83" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.24A10.8 10.8 0 0 1 12 5.04c6 0 9.75 6.96 9.75 6.96a16.8 16.8 0 0 1-3.02 3.78M6.18 6.18C3.66 7.8 2.25 12 2.25 12s3.75 6.96 9.75 6.96c1.18 0 2.25-.28 3.2-.74" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="password_confirmation" class="text-sm font-medium text-slate-700">Konfirmasi password baru</label>
                        <div class="relative mt-2">
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                autocomplete="new-password"
                                minlength="8"
                                class="w-full px-4 py-3 pr-12 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
                                required
                            >
                            <button
                                type="button"
                                class="absolute right-3 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                                data-password-toggle="password_confirmation"
                                aria-label="Tampilkan konfirmasi password"
                                aria-pressed="false"
                                title="Tampilkan konfirmasi password"
                            >
                                <svg data-eye-open xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-5 h-5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg data-eye-closed xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-5 h-5 hidden" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.59a2 2 0 0 0 2.83 2.83" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.24A10.8 10.8 0 0 1 12 5.04c6 0 9.75 6.96 9.75 6.96a16.8 16.8 0 0 1-3.02 3.78M6.18 6.18C3.66 7.8 2.25 12 2.25 12s3.75 6.96 9.75 6.96c1.18 0 2.25-.28 3.2-.74" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-3 rounded-xl bg-emerald-500 text-white text-sm font-semibold hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:ring-offset-2 transition-colors"
                    >
                        Simpan Password Baru
                    </button>
                </form>

                <a href="{{ route('login') }}" class="inline-flex mt-5 text-sm font-semibold text-emerald-600 hover:text-emerald-700">
                    Kembali ke Login
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-password-toggle]').forEach(function (toggleButton) {
                const inputId = toggleButton.getAttribute('data-password-toggle');
                const passwordInput = document.getElementById(inputId);

                if (!passwordInput) {
                    return;
                }

                toggleButton.addEventListener('click', function () {
                    const shouldShowPassword = passwordInput.type === 'password';

                    passwordInput.type = shouldShowPassword ? 'text' : 'password';
                    toggleButton.setAttribute('aria-pressed', String(shouldShowPassword));
                    toggleButton.setAttribute(
                        'aria-label',
                        shouldShowPassword ? 'Sembunyikan password' : 'Tampilkan password'
                    );
                    toggleButton.setAttribute(
                        'title',
                        shouldShowPassword ? 'Sembunyikan password' : 'Tampilkan password'
                    );

                    const eyeOpen = toggleButton.querySelector('[data-eye-open]');
                    const eyeClosed = toggleButton.querySelector('[data-eye-closed]');

                    if (eyeOpen) {
                        eyeOpen.classList.toggle('hidden', shouldShowPassword);
                    }

                    if (eyeClosed) {
                        eyeClosed.classList.toggle('hidden', !shouldShowPassword);
                    }
                });
            });
        });
    </script>
</body>
</html>
