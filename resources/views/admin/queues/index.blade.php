@extends('layouts.admin')

@section('title', 'Kelola Antrean Konsultasi — Admin PHQScan')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">
            Pantau &amp; Kelola Antrean{{ $selectedClass ? ' — Kelas '.$selectedClass->class_name : '' }}
        </h1>
        <p class="text-sm text-slate-600">
            Panggil, selesaikan, atau pantau status antrean masuk (<code>waiting</code>, <code>called</code>, <code>completed</code>, <code>forfeited</code>), serta reset sesi konsultasi harian.
        </p>
    </div>

    @if ($statusCounts['all'] > 0)
        <form
            method="POST"
            action="{{ route('admin.queues.reset') }}"
            onsubmit="return confirm('Reset sesi antrean? Semua {{ $statusCounts['all'] }} antrean{{ $selectedClass ? ' pada Kelas '.$selectedClass->class_name : ' pada SELURUH kelas' }} beserta file PNG-nya akan dihapus agar antrean mulai kembali dari 01.')"
        >
            @csrf
            @method('DELETE')
            @if ($classId)
                <input type="hidden" name="class_id" value="{{ $classId }}">
            @endif
            <button
                type="submit"
                class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-semibold shadow-sm cursor-pointer transition"
            >
                Reset Antrean{{ $selectedClass ? ' Kelas '.$selectedClass->class_name : ' Harian (Semua Kelas)' }} ({{ $statusCounts['all'] }})
            </button>
        </form>
    @endif
</div>

{{-- Ringkasan Filter Status Cepat --}}
<div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
    <a
        href="{{ route('admin.queues.index', array_filter(['class_id' => $classId, 'q' => $search])) }}"
        class="px-3 py-1.5 rounded-full border transition {{ $statusFilter === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}"
    >
        Semua ({{ $statusCounts['all'] }})
    </a>
    @foreach ($statuses as $st)
        <a
            href="{{ route('admin.queues.index', array_filter(['class_id' => $classId, 'status' => $st->value, 'q' => $search])) }}"
            class="px-3 py-1.5 rounded-full border transition {{ $statusFilter === $st->value ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}"
        >
            {{ $st->label() }} / {{ $st->value }} ({{ $statusCounts[$st->value] }})
        </a>
    @endforeach
</div>

{{-- Filter Kelas, Status & Pencarian --}}
<form method="GET" action="{{ route('admin.queues.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
    <select
        name="class_id"
        class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none"
    >
        <option value="">Semua Kelas (1A–6B)</option>
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected((string) $classId === (string) $class->id)>
                Kelas {{ $class->class_name }} ({{ $class->waiting_count }} menunggu / {{ $class->queues_count }} total)
            </option>
        @endforeach
    </select>

    <select
        name="status"
        class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none"
    >
        <option value="">Semua Status</option>
        @foreach ($statuses as $st)
            <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>
                {{ $st->label() }} ({{ $st->value }})
            </option>
        @endforeach
    </select>

    <input
        type="text"
        name="q"
        value="{{ $search }}"
        placeholder="Cari nomor antrean atau device_token..."
        class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
    >

    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
        Filter
    </button>

    @if ($search !== '' || $classId || $statusFilter !== '')
        <a href="{{ route('admin.queues.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium text-center">
            Reset
        </a>
    @endif
</form>

{{-- Tabel Antrean (Nomor Antrean, Kelas, Status, device_token disingkat, Waktu Scan, Aksi) --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    @if ($queues->isEmpty())
        <div class="p-10 text-center text-sm text-slate-500">
            Belum ada antrean pada filter yang dipilih.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">No. Antrean</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Device Token</th>
                        <th class="px-4 py-3">Waktu Scan</th>
                        <th class="px-4 py-3 text-right">Aksi Guru / Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($queues as $queue)
                        @php($status = $queue->status)
                        <tr class="align-middle hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center justify-center w-12 h-10 rounded-xl {{ $status->value === 'forfeited' ? 'bg-slate-300 text-slate-600 line-through' : 'bg-slate-900 text-white' }} font-black text-lg">
                                    {{ $queue->formatted_number }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 font-bold text-xs">
                                    {{ $queue->schoolClass->class_name }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $status->badgeClasses() }}">
                                    {{ $status->label() }}
                                </span>
                                <div class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $status->value }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span
                                    class="inline-block font-mono text-xs bg-slate-100 border border-slate-200 text-slate-700 px-2 py-1 rounded-md"
                                    title="{{ $queue->device_token }}"
                                >
                                    {{ $queue->shortDeviceToken() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                <div class="font-medium text-slate-800">
                                    {{ $queue->scanned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </div>
                                @if ($queue->called_at)
                                    <div class="text-[11px] text-blue-600">Dipanggil: {{ $queue->called_at->timezone('Asia/Jakarta')->format('H:i') }}</div>
                                @endif
                                @if ($queue->completed_at)
                                    <div class="text-[11px] text-emerald-600">Selesai: {{ $queue->completed_at->timezone('Asia/Jakarta')->format('H:i') }}</div>
                                @endif
                                @if ($queue->forfeited_at)
                                    <div class="text-[11px] text-rose-600">Hangus: {{ $queue->forfeited_at->timezone('Asia/Jakarta')->format('H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    @if ($status->value === 'waiting')
                                        <form method="POST" action="{{ route('admin.queues.status', $queue) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="called">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                                                Panggil
                                            </button>
                                        </form>
                                    @endif

                                    @if (in_array($status->value, ['waiting', 'called'], true))
                                        <form method="POST" action="{{ route('admin.queues.status', $queue) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                                                Selesai
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.queues.status', $queue) }}" onsubmit="return confirm('Hanguskan antrean #{{ $queue->formatted_number }} (Kelas {{ $queue->schoolClass->class_name }})?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="forfeited">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold cursor-pointer">
                                                Hanguskan
                                            </button>
                                        </form>
                                    @endif

                                    @if ($status->value === 'called')
                                        <form method="POST" action="{{ route('admin.queues.status', $queue) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="waiting">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold cursor-pointer">
                                                Menunggu
                                            </button>
                                        </form>
                                    @endif

                                    <a
                                        href="{{ route('admin.queues.image', ['queue' => $queue, 'v' => $queue->updated_at?->timestamp]) }}"
                                        target="_blank"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold"
                                    >
                                        PNG
                                    </a>

                                    <form method="POST" action="{{ route('admin.queues.destroy', $queue) }}" onsubmit="return confirm('Hapus permanen antrean #{{ $queue->formatted_number }} (Kelas {{ $queue->schoolClass->class_name }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-red-100 text-slate-600 hover:text-red-700 border border-slate-200 text-xs font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-200">
            {{ $queues->links() }}
        </div>
    @endif
</div>
@endsection
