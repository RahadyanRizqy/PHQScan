<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin / Guru — PHQScan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pelitahati_logo_v4.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 text-slate-900 antialiased flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-6 sm:p-8 border border-slate-200">
        <div class="mb-6">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-semibold mb-3">
                Pelita Hati School &bull; Panel Admin &amp; Guru
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Login Dasbor PHQScan</h1>
            <p class="text-sm text-slate-600 mt-1">
                Masuk untuk memantau antrean konsultasi per kelas (1A–6B), memanggil antrean, dan mencetak QR Code kelas.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.attempt') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email Admin / Guru</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="admin@pelitahati.sch.id"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-12 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                    >
                    <button type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan password" aria-pressed="false" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
                        <svg data-password-icon="show" aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.375-6.75 9.75-6.75S21.75 12 21.75 12 18.375 18.75 12 18.75 2.25 12 2.25 12Z" />
                            <circle cx="12" cy="12" r="2.25" />
                        </svg>
                        <svg data-password-icon="hide" aria-hidden="true" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.584 10.587A2.25 2.25 0 0 0 13.41 13.41M9.88 5.32A10.13 10.13 0 0 1 12 5.25c6.375 0 9.75 6.75 9.75 6.75a18.51 18.51 0 0 1-3.18 4.22M6.61 6.61A18.62 18.62 0 0 0 2.25 12s3.375 6.75 9.75 6.75a10.4 10.4 0 0 0 4.22-.9" />
                        </svg>
                        <span class="sr-only" data-password-toggle-text>Tampilkan password</span>
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-blue-600">
                <span>Ingat sesi admin</span>
            </label>

            <button
                type="submit"
                class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm shadow-sm cursor-pointer transition"
            >
                Masuk Dasbor Admin / Guru
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 text-center">
            <a href="{{ route('home') }}" class="text-xs font-medium text-slate-500 hover:text-blue-600">
                &larr; Kembali ke Portal Scan Wali Murid
            </a>
        </div>
    </div>
</body>
</html>
