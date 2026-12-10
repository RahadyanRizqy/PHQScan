<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak QR Kelas {{ $schoolClass->class_name }} — PHQScan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pelitahati_logo_v4.png') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 flex flex-col items-center justify-center p-6">
    <div class="no-print mb-5 flex items-center gap-3">
        <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm cursor-pointer">
            Cetak Halaman Ini
        </button>
        <a href="{{ route('admin.classes.qr-download', $schoolClass) }}" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm">
            Download PNG (1080×1080)
        </a>
        <a href="{{ route('admin.classes.index') }}" class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 font-semibold text-sm">
            Kembali
        </a>
    </div>

    <div class="bg-white border-4 border-slate-900 rounded-3xl p-10 max-w-lg w-full text-center shadow-lg">
        <div class="text-sm font-bold uppercase tracking-widest text-blue-600">PHQScan — Antrean Konsultasi Wali Murid</div>
        <h1 class="text-5xl font-black text-slate-900 mt-2 mb-2">CLASS {{ $schoolClass->class_name }}</h1>
        <p class="text-slate-600 text-base mb-6">
            Buka PHQScan tanpa login lalu scan QR Code ini untuk mengambil nomor antrean konsultasi dengan guru.
        </p>

        <div class="mx-auto w-72 h-72 p-4 border-2 border-slate-200 rounded-2xl bg-white flex items-center justify-center">
            <img src="{{ $qrSvgUri }}" alt="QR Code Kelas {{ $schoolClass->class_name }}" class="w-full h-full object-contain">
        </div>

        <div class="mt-6 font-mono text-lg font-bold tracking-wider text-slate-700 bg-slate-100 py-2 px-4 rounded-xl inline-block">
            {{ $schoolClass->class_code }}
        </div>
    </div>
</body>
</html>
