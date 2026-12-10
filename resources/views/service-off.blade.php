<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan Tidak Tersedia — PHQScan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pelitahati_logo_v4.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <img
                    src="{{ asset('images/pelitahati_logo_v4.png') }}"
                    alt="Pelita Hati School"
                    class="w-10 h-10 rounded-full object-contain bg-white p-0.5 shadow-sm border border-slate-200"
                >
                <div>
                    <div class="font-bold text-slate-900 leading-tight">PHQScan</div>
                    <div class="text-[11px] text-slate-500 leading-tight">Antrean Konsultasi Wali Murid</div>
                </div>
            </div>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200">
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                Layanan Nonaktif
            </span>
        </div>
    </header>

    <main class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 py-12 sm:py-16 flex items-center justify-center">
        <div class="max-w-lg w-full bg-white rounded-3xl border border-slate-200 shadow-sm p-8 sm:p-10 text-center">
            <div class="mx-auto w-16 h-16 rounded-2xl bg-rose-50 border border-rose-200 flex items-center justify-center mb-6">
                <svg class="w-8 h-8 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636a9 9 0 11-12.728 0M12 3v9" />
                </svg>
            </div>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold mb-4">
                Pelita Hati School
            </span>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mb-3">
                Layanan Ditutup Sementara
            </h1>

            <p class="text-slate-600 text-base sm:text-lg leading-relaxed mb-7">
                Layanan PHQScan sedang tidak tersedia silahkan tunggu lain waktu
            </p>

            <a
                href="{{ route('home') }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition"
            >
                Coba Muat Ulang
            </a>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} PHQScan — Pelita Hati School</span>
        </div>
    </footer>
</body>
</html>
