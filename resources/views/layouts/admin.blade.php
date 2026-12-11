<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin PHQScan')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pelitahati_logo_v4.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased flex flex-col">
    <header class="bg-slate-900 text-white border-b border-slate-800 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img
                        src="{{ asset('images/pelitahati_logo_v4.png') }}"
                        alt="Pelita Hati School"
                        class="w-10 h-10 rounded-full object-contain bg-white p-0.5 shadow-sm"
                    >
                    <div>
                        <div class="font-bold leading-tight">PHQScan Admin</div>
                        <div class="text-[11px] text-slate-400 leading-tight">Panel Admin &amp; Guru</div>
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-1 text-sm">
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                        Ringkasan
                    </a>
                    <a href="{{ route('admin.classes.index') }}" class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('admin.classes.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                        Kelas &amp; QR
                    </a>
                    <a href="{{ route('admin.queues.index') }}" class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('admin.queues.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                        Antrean
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-3 text-sm">
                <span class="hidden sm:inline text-slate-300 text-xs">
                    {{ Auth::guard('admin')->user()->email }}
                </span>
                <form method="POST" action="{{ route('admin.system.reset') }}" onsubmit="return confirm('PERINGATAN: Reset seluruh data sistem akan menghapus semua antrean, kelas, kode QR, dan pengaturan layanan. Akun admin tidak dihapus. Tindakan ini tidak dapat dibatalkan. Lanjutkan?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-700 hover:bg-red-600 text-white text-xs font-semibold cursor-pointer transition">
                        Reset Sistem
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold cursor-pointer transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Mobile Nav --}}
        <div class="md:hidden border-t border-slate-800 px-3 py-2 flex items-center gap-1 overflow-x-auto text-xs">
            <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300' }}">Ringkasan</a>
            <a href="{{ route('admin.classes.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.classes.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300' }}">Kelas &amp; QR</a>
            <a href="{{ route('admin.queues.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.queues.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300' }}">Antrean</a>
        </div>
    </header>

    <main id="admin-content" class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm">
                <div class="font-semibold mb-1">Terjadi kesalahan:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
