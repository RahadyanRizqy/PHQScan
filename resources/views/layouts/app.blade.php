<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PHQScan — Antrean Konsultasi Wali Murid')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pelitahati_logo_v4.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img
                    src="{{ asset('images/pelitahati_logo_v4.png') }}"
                    alt="Pelita Hati School"
                    class="w-10 h-10 rounded-full object-contain bg-white p-0.5 shadow-sm border border-slate-200"
                >
                <div>
                    <div class="font-bold text-slate-900 leading-tight">PHQScan</div>
                    <div class="text-[11px] text-slate-500 leading-tight">Antrean Konsultasi Wali Murid</div>
                </div>
            </a>

            <nav class="flex items-center gap-2 text-xs sm:text-sm">
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Scan Langsung Tanpa Login
                </span>
                <a href="{{ route('admin.login') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 hover:text-slate-900 text-xs font-semibold transition">
                    Admin / Guru
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} PHQScan — Pelita Hati School</span>
        </div>
    </footer>
</body>
</html>
