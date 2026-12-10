@extends('layouts.admin')

@section('title', 'Ringkasan Admin — PHQScan')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Ringkasan Dasbor Admin &amp; Guru</h1>
        <p class="text-sm text-slate-600">Pantau antrean konsultasi wali murid secara langsung per kelas (1A–6B) tanpa login wali murid.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.classes.index') }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-semibold">
            Kelola QR Kelas
        </a>
        <a href="{{ route('admin.queues.index') }}" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
            Kelola Antrean
        </a>
    </div>
</div>

{{-- Kontrol Switch Layanan PHQScan (Enable / Disable Portal Publik) --}}
<div
    id="service-control-card"
    class="rounded-2xl border p-5 shadow-sm transition-colors duration-300 {{ $serviceEnabled ? 'bg-white border-emerald-200' : 'bg-rose-50/70 border-rose-300' }}"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">Kontrol Layanan Portal Scan Wali Murid</h2>
                <span
                    id="service-status-badge"
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border transition-colors duration-300 {{ $serviceEnabled ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-rose-100 text-rose-800 border-rose-200' }}"
                >
                    <span
                        id="service-status-dot"
                        class="w-2 h-2 rounded-full {{ $serviceEnabled ? 'bg-emerald-500 animate-pulse' : 'bg-rose-600' }}"
                    ></span>
                    <span id="service-status-label">{{ $serviceEnabled ? 'Layanan Aktif (ON)' : 'Layanan Dimatikan (OFF)' }}</span>
                </span>
            </div>
            <p id="service-desc-on" class="text-sm text-slate-600 {{ $serviceEnabled ? '' : 'hidden' }}">
                Portal scan QR konsultasi terbuka untuk wali murid. Geser switch ke kiri untuk menutup layanan sementara di luar jam konsultasi.
            </p>
            <p id="service-desc-off" class="text-sm text-slate-600 {{ $serviceEnabled ? 'hidden' : '' }}">
                Portal scan publik sedang dinonaktifkan dan pengunjung diarahkan ke
                <a href="{{ route('service.off') }}" target="_blank" class="font-mono text-xs font-semibold text-rose-700 underline hover:text-rose-900">/off</a>.
                Geser switch ke kanan untuk membuka layanan kembali.
            </p>
        </div>

        <form
            id="service-switch-form"
            method="POST"
            action="{{ route('admin.service.toggle') }}"
            data-enabled="{{ $serviceEnabled ? '1' : '0' }}"
            class="flex items-center gap-3 shrink-0 self-start sm:self-center select-none"
        >
            @csrf
            @method('PATCH')
            <input id="service-enabled-input" type="hidden" name="enabled" value="{{ $serviceEnabled ? '0' : '1' }}">

            <span
                id="service-label-off"
                class="text-xs font-extrabold uppercase tracking-wider transition-colors duration-200 {{ $serviceEnabled ? 'text-slate-400' : 'text-rose-600' }}"
            >
                OFF
            </span>

            <button
                id="service-toggle-switch"
                type="submit"
                role="switch"
                aria-checked="{{ $serviceEnabled ? 'true' : 'false' }}"
                aria-label="{{ $serviceEnabled ? 'Matikan layanan PHQScan' : 'Aktifkan layanan PHQScan' }}"
                class="relative inline-flex items-center w-20 h-10 p-1 rounded-full border-2 shadow-inner cursor-pointer touch-none transition-all duration-300 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 {{ $serviceEnabled ? 'bg-gradient-to-r from-emerald-500 to-green-500 border-emerald-600/30 focus:ring-emerald-500' : 'bg-gradient-to-r from-rose-500 to-pink-500 border-rose-600/30 focus:ring-rose-500' }}"
            >
                <span class="sr-only">{{ $serviceEnabled ? 'Matikan layanan PHQScan' : 'Aktifkan layanan PHQScan' }}</span>

                <span
                    id="service-icon-on"
                    class="pointer-events-none absolute left-2.5 flex items-center justify-center text-white transition-opacity duration-200 {{ $serviceEnabled ? 'opacity-100' : 'opacity-0' }}"
                >
                    <svg class="w-4 h-4 drop-shadow-xs" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </span>

                <span
                    id="service-icon-off"
                    class="pointer-events-none absolute right-2.5 flex items-center justify-center text-white transition-opacity duration-200 {{ $serviceEnabled ? 'opacity-0' : 'opacity-100' }}"
                >
                    <svg class="w-4 h-4 drop-shadow-xs" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </span>

                <span
                    id="service-switch-knob"
                    style="transform: translateX({{ $serviceEnabled ? '40px' : '0px' }});"
                    class="pointer-events-none relative z-10 inline-flex items-center justify-center w-7 h-7 rounded-full bg-gradient-to-b from-white to-slate-100 border border-white/80 shadow-[0_2px_6px_rgba(15,23,42,0.32)] transition-transform duration-300 ease-out"
                >
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-200/70 shadow-inner"></span>
                </span>
            </button>

            <span
                id="service-label-on"
                class="text-xs font-extrabold uppercase tracking-wider transition-colors duration-200 {{ $serviceEnabled ? 'text-emerald-600' : 'text-slate-400' }}"
            >
                ON
            </span>
        </form>
    </div>

    <div
        id="service-live-feedback"
        class="hidden mt-4 px-3.5 py-2.5 rounded-xl text-xs font-semibold border transition-all duration-200"
    ></div>
</div>

{{-- Kartu Statistik --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Kelas</div>
        <div class="text-3xl font-extrabold text-slate-900 mt-1">{{ $totalClasses }}</div>
        <div class="text-xs text-slate-500 mt-1">1A – 6B siap scan</div>
    </div>
    <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-amber-700">Menunggu</div>
        <div class="text-3xl font-extrabold text-amber-600 mt-1">{{ $waitingCount }}</div>
        <div class="text-xs text-slate-500 mt-1">Status <code>waiting</code></div>
    </div>
    <div class="bg-white rounded-2xl border border-blue-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-blue-700">Dipanggil</div>
        <div class="text-3xl font-extrabold text-blue-600 mt-1">{{ $calledCount }}</div>
        <div class="text-xs text-slate-500 mt-1">Status <code>called</code></div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Selesai</div>
        <div class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $completedCount }}</div>
        <div class="text-xs text-slate-500 mt-1">Status <code>completed</code></div>
    </div>
    <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-sm col-span-2 sm:col-span-1">
        <div class="text-xs font-semibold uppercase tracking-wider text-rose-700">Hangus</div>
        <div class="text-3xl font-extrabold text-rose-600 mt-1">{{ $forfeitedCount }}</div>
        <div class="text-xs text-slate-500 mt-1">Status <code>forfeited</code></div>
    </div>
</div>

{{-- Rekap Per Kelas --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-bold text-slate-900">Rekap Antrean Per Kelas</h2>
        <span class="text-xs text-slate-500">Klik kelas untuk memantau &amp; memanggil antrean</span>
    </div>
    <div class="p-5 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
        @foreach ($classes as $class)
            <a href="{{ route('admin.queues.index', ['class_id' => $class->id]) }}" class="p-3.5 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 transition">
                <div class="flex items-center justify-between">
                    <span class="text-lg font-extrabold text-slate-900">{{ $class->class_name }}</span>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $class->queues_count }}</span>
                </div>
                <div class="mt-2 space-y-0.5 text-[11px]">
                    <div class="text-amber-700 font-semibold">Menunggu: {{ $class->waiting_count }}</div>
                    <div class="text-blue-700 font-semibold">Dipanggil: {{ $class->called_count }}</div>
                    <div class="text-emerald-700">Selesai: {{ $class->completed_count }}</div>
                    @if ($class->forfeited_count > 0)
                        <div class="text-rose-600">Hangus: {{ $class->forfeited_count }}</div>
                    @endif
                </div>
            </a>
        @endforeach
    </div>
</div>

{{-- Scan Terbaru --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-bold text-slate-900">Scan Antrean Terbaru ({{ $totalQueues }} total)</h2>
        <a href="{{ route('admin.queues.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Kelola semua &rarr;</a>
    </div>
    @if ($recentQueues->isEmpty())
        <div class="p-8 text-center text-sm text-slate-500">
            Belum ada nomor antrean yang masuk. Antrean akan muncul segera setelah wali murid memindai QR Code kelas.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">No. Antrean</th>
                        <th class="px-5 py-3">Kelas</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Device Token</th>
                        <th class="px-5 py-3">Waktu Scan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($recentQueues as $queue)
                        <tr>
                            <td class="px-5 py-3 font-extrabold text-slate-900">{{ $queue->formatted_number }}</td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold text-xs">{{ $queue->schoolClass->class_name }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $queue->status->badgeClasses() }}">
                                    {{ $queue->status->label() }} ({{ $queue->status->value }})
                                </span>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600" title="{{ $queue->device_token }}">
                                {{ $queue->shortDeviceToken() }}
                            </td>
                            <td class="px-5 py-3 text-slate-500 whitespace-nowrap">
                                {{ $queue->scanned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
