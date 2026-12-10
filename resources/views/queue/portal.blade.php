@extends('layouts.app')

@section('title', 'Antrean Konsultasi Wali Murid — PHQScan')

@section('content')
<div
    id="phqscan-portal"
    data-current-url="{{ route('queue.current') }}"
    data-scan-url="{{ route('queue.scan') }}"
    data-has-initial-queue="{{ $queue ? '1' : '0' }}"
    data-initial-active="{{ ($queue && $queue->status->isActive()) ? '1' : '0' }}"
    class="max-w-xl mx-auto space-y-5"
>
    {{-- Informasi antrean dan sesi browser --}}
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-950 text-xs sm:text-sm flex items-start gap-3 shadow-xs">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <p class="leading-relaxed">
            <strong class="font-bold">Perhatian:</strong>
            Scan ulang dengan browser yang sama akan mempertahankan nomor antrean untuk kelas yang sudah pernah dipindai. Setiap kelas memiliki antrean sendiri; jika data browser dihapus, antrean lama tidak dapat dipulihkan dari perangkat ini.
        </p>
    </div>

    {{-- Notifikasi Sukses / Hangus Sebelumnya (Server-side maupun JS) --}}
    @if (session('scan_notice'))
        <div id="scan-success-banner" class="p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-medium">
            {{ session('scan_notice') }}
        </div>
    @else
        <div id="scan-success-banner" class="hidden p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-medium"></div>
    @endif

    {{-- Error Alert (Server-side maupun JS Scan) --}}
    @if ($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm font-medium flex items-start gap-3">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <div id="qr-scan-error" class="hidden p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm font-medium flex items-start gap-3">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <div id="qr-scan-error-text"></div>
    </div>

    {{-- Seksi Kartu Antrean (mempertahankan desain visual kartu antrean PHQrueue tanpa Parent/Student) --}}
    <section id="queue-card-section" class="space-y-4 {{ $queue ? '' : 'hidden' }}">
        <div class="bg-white rounded-2xl border-2 border-slate-800 shadow-md overflow-hidden">
            <div class="h-2 bg-blue-600 w-full"></div>
            <div class="px-6 py-8 sm:px-10 sm:py-10 text-center">
                <div class="text-xs sm:text-sm font-bold uppercase tracking-widest text-blue-600 mb-1">
                    Pelita Hati School
                </div>
                <div class="text-sm sm:text-base font-bold uppercase tracking-widest text-slate-500">
                    Queue Card
                </div>

                <div
                    id="card-queue-number"
                    class="my-4 text-7xl sm:text-8xl font-black tracking-tight text-slate-900 leading-none"
                >
                    {{ $queue?->formatted_number ?? '--' }}
                </div>

                <div
                    id="card-class-label"
                    class="text-lg sm:text-xl font-bold tracking-wide text-slate-700"
                >
                    CLASS &ndash; {{ $queue?->schoolClass?->class_name ?? '-' }}
                </div>

                <div class="mt-8 pt-5 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-slate-500">Status:</span>
                        <span
                            id="card-status-badge"
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $queue ? $queue->status->badgeClasses() : 'bg-slate-100 text-slate-700 border-slate-200' }}"
                        >
                            {{ $queue?->status?->label() ?? '-' }}
                        </span>
                    </div>
                    <div class="text-xs sm:text-sm text-slate-600">
                        <span class="font-semibold text-slate-500">Waktu Scan:</span>
                        <span id="card-scanned-at">
                            {{ $queue?->scanned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }} WIB
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Aksi Kartu Antrean: Download PNG, Pratinjau, Perbarui Status, & Scan Ulang --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <a
                    id="btn-download-ticket"
                    href="{{ $queue ? route('queue.download', ['device_token' => $queue->device_token]) : '#' }}"
                    class="inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                    </svg>
                    Download PNG
                </a>

                <button
                    id="btn-refresh-status"
                    type="button"
                    class="inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 font-semibold text-sm cursor-pointer transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Perbarui Status
                </button>
            </div>

            <details class="group">
                <summary class="text-xs font-semibold text-slate-500 cursor-pointer hover:text-slate-700 select-none text-center">
                    Lihat pratinjau file gambar PNG Queue Card
                </summary>
                <div class="mt-3 p-2 bg-slate-50 rounded-xl border border-slate-200">
                    <img
                        id="card-ticket-preview"
                        src="{{ $queue ? route('queue.image', ['device_token' => $queue->device_token, 'v' => $queue->updated_at?->timestamp]) : '' }}"
                        alt="Queue Card {{ $queue?->formatted_number }}"
                        class="w-full h-auto rounded-lg"
                    >
                </div>
            </details>

            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                <p class="text-xs text-slate-500">
                    Tunjukkan kartu ini kepada guru saat giliran konsultasi Anda dipanggil.
                </p>
                <button
                    id="btn-toggle-rescan"
                    type="button"
                    class="shrink-0 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold cursor-pointer transition"
                >
                    Scan Ulang QR Kelas
                </button>
            </div>
        </div>
    </section>

    {{-- Seksi Scanner QR Code 3 Lapis (Langsung Tampil bila Belum Punya Antrean, atau Saat Klik Scan Ulang) --}}
    <section
        id="qr-scanner-root"
        data-scan-url="{{ route('queue.scan') }}"
        class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center space-y-5 {{ ($queue && $queue->status->isActive()) ? 'hidden' : '' }}"
    >
        <div>
            <h1 id="scanner-heading" class="text-xl sm:text-2xl font-bold text-slate-900">
                {{ ($queue && $queue->status->isActive()) ? 'Scan Ulang QR Code Kelas' : 'Ambil Nomor Antrean Konsultasi' }}
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                Arahkan kamera ke QR Code yang tertempel di ruang kelas guru tujuan Anda untuk langsung mendapatkan nomor antrean.
            </p>
        </div>

        <div id="rescan-active-warning" class="{{ ($queue && $queue->status->isActive()) ? '' : 'hidden' }} text-left text-xs text-rose-900 bg-rose-50 border border-rose-300 rounded-xl p-3.5">
            <strong>Info antrean:</strong> Nomor antrean disimpan per kelas. Scan ulang kelas yang sama akan mempertahankan nomor sebelumnya; scan kelas lain akan membuat antrean untuk kelas tersebut.
        </div>

        <div id="qr-https-warning" class="hidden text-left text-xs text-amber-900 bg-amber-50 border border-amber-300 rounded-xl p-3.5">
            <strong>Info Akses Kamera Live:</strong> Halaman ini sedang dibuka via <code>HTTP</code> non-localhost sehingga browser memblokir kamera live. Untuk kamera live di HP/laptop lain, buka melalui <strong>HTTPS</strong> — atau langsung gunakan tombol <strong>Foto QR (Kamera HP / Galeri)</strong> di bawah ini yang tetap berfungsi tanpa HTTPS.
        </div>

        <button
            id="btn-start-scan"
            type="button"
            class="w-full py-5 px-6 rounded-2xl bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-extrabold text-xl shadow-md flex items-center justify-center gap-3 cursor-pointer transition"
        >
            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 7h3v3H7V7zm7 0h3v3h-3V7zM7 14h3v3H7v-3zm7 3h3m-3-3h.01M17 14h.01" />
            </svg>
            <span>Scan QR Kelas</span>
        </button>

        {{-- Alternatif Foto QR via Kamera Native HP / Upload Gambar (tetap jalan di HTTP maupun HTTPS) --}}
        <div>
            <label
                for="qr-file-input"
                class="w-full py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 font-semibold text-sm flex items-center justify-center gap-2 cursor-pointer transition"
            >
                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Foto QR (Kamera HP / Galeri)</span>
            </label>
            <input
                id="qr-file-input"
                type="file"
                accept="image/*"
                capture="environment"
                class="hidden"
            >
            <div id="qr-file-decoder" class="hidden"></div>
        </div>

        <div id="qr-reader-wrap" class="hidden space-y-3">
            <div id="qr-reader" class="w-full max-w-sm mx-auto overflow-hidden rounded-xl border-2 border-blue-500 bg-black"></div>
            <button
                id="btn-stop-scan"
                type="button"
                class="hidden px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-sm font-semibold cursor-pointer transition"
            >
                Tutup Kamera
            </button>
        </div>

        <div id="qr-scan-status" class="hidden text-sm font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5"></div>

        {{-- Input Manual class_code untuk testing / perangkat tanpa kamera --}}
        <div class="pt-5 border-t border-slate-200 text-left">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">
                Input Manual Kode Kelas (Testing / Tanpa Kamera)
            </div>
            <form id="manual-scan-form" method="POST" action="{{ route('queue.scan') }}" class="flex flex-col sm:flex-row gap-2">
                @csrf
                <input
                    id="manual-device-token-input"
                    type="hidden"
                    name="device_token"
                    value="{{ $initialDeviceToken ?? '' }}"
                >
                <input
                    id="manual-class-code-input"
                    type="text"
                    name="class_code"
                    value="{{ old('class_code') }}"
                    required
                    placeholder="Masukkan class_code (misal: PHQ-2A-5287R4)"
                    class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold cursor-pointer transition"
                >
                    Kirim Kode
                </button>
            </form>
        </div>
    </section>

    {{-- Informasi Perangkat Ringkas (Hanya ID Perangkat Disingkat untuk Transparansi) --}}
    <div class="text-center text-[11px] text-slate-400">
        ID Perangkat Browser: <span id="device-token-display" class="font-mono text-slate-500">Menyiapkan...</span>
    </div>
</div>
@endsection
