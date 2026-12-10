@extends('layouts.admin')

@section('title', 'Kelola Kelas & QR Code — Admin PHQScan')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kelola Kelas &amp; QR Code</h1>
        <p class="text-sm text-slate-600">
            Kelola seluruh kelas ({{ $classes->count() }} kelas terdaftar), lihat kode unik <code>class_code</code>, serta unduh atau cetak poster QR Code PNG berlogo untuk tiap ruang kelas konsultasi.
        </p>
    </div>
</div>

{{-- Form Tambah Kelas Baru (Opsional) --}}
<details class="bg-white rounded-2xl border border-slate-200 shadow-sm">
    <summary class="px-5 py-3.5 text-sm font-bold text-slate-800 cursor-pointer select-none">
        + Tambah Kelas Baru
    </summary>
    <form method="POST" action="{{ route('admin.classes.store') }}" class="px-5 pb-5 pt-2 border-t border-slate-100 flex flex-col sm:flex-row gap-3">
        @csrf
        <input
            type="text"
            name="class_name"
            required
            placeholder="Nama Kelas (misal: 6C)"
            class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none"
        >
        <input
            type="text"
            name="class_code"
            placeholder="class_code (kosongkan untuk auto-generate)"
            class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none"
        >
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">
            Simpan Kelas
        </button>
    </form>
</details>

{{-- Grid Kartu 14 Kelas + QR Code --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @foreach ($classes as $schoolClass)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-2xl font-extrabold text-slate-900">Kelas {{ $schoolClass->class_name }}</span>
                    </div>
                    <div class="text-xs text-slate-500">Kode QR (<code>class_code</code>):</div>
                    <div class="font-mono text-xs font-bold bg-slate-100 border border-slate-200 text-slate-800 px-2.5 py-1 rounded-lg break-all">
                        {{ $schoolClass->class_code }}
                    </div>
                    <div class="pt-1 flex items-center gap-3 text-xs text-slate-600">
                        <span>Aktif: <strong class="text-blue-700">{{ $schoolClass->active_queues_count }}</strong></span>
                        <span>Total Scan: <strong class="text-emerald-700">{{ $schoolClass->queues_count }}</strong></span>
                    </div>
                </div>

                <div class="w-28 h-28 shrink-0 rounded-xl border border-slate-200 p-1.5 bg-white flex items-center justify-center">
                    <img
                        src="{{ $schoolClass->qr_svg_uri }}"
                        alt="QR Kelas {{ $schoolClass->class_name }}"
                        class="w-full h-full object-contain"
                    >
                </div>
            </div>

            <div class="space-y-2 pt-3 border-t border-slate-100">
                <div class="grid grid-cols-2 gap-2">
                    <a
                        href="{{ route('admin.classes.qr-download', $schoolClass) }}"
                        class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition"
                    >
                        Download QR PNG
                    </a>
                    <a
                        href="{{ route('admin.classes.qr-print', $schoolClass) }}"
                        target="_blank"
                        class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition"
                    >
                        Cetak Poster QR
                    </a>
                </div>

                <details class="pt-1">
                    <summary class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer select-none">
                        Kelola / Ubah Kode Kelas
                    </summary>
                    <div class="mt-2.5 space-y-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <form method="POST" action="{{ route('admin.classes.update', $schoolClass) }}" class="space-y-2">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-3 gap-2">
                                <input type="text" name="class_name" value="{{ $schoolClass->class_name }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                <input type="text" name="class_code" value="{{ $schoolClass->class_code }}" required class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono bg-white">
                            </div>
                            <button type="submit" class="w-full py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </form>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <form method="POST" action="{{ route('admin.classes.regenerate-code', $schoolClass) }}" onsubmit="return confirm('Generate ulang class_code untuk kelas {{ $schoolClass->class_name }}? QR lama tidak akan berlaku lagi.')">
                                @csrf
                                <button type="submit" class="text-xs font-semibold text-amber-700 hover:underline cursor-pointer">
                                    Regenerate Kode QR
                                </button>
                            </form>

                            @if ($schoolClass->queues_count === 0)
                                <form method="POST" action="{{ route('admin.classes.destroy', $schoolClass) }}" onsubmit="return confirm('Hapus kelas {{ $schoolClass->class_name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">
                                        Hapus Kelas
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </details>
            </div>
        </div>
    @endforeach
</div>
@endsection
