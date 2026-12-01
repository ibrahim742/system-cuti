<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if(\App\Models\Setting::get('favicon'))
    <link rel="icon" type="image/png" href="{{ Storage::url(\App\Models\Setting::get('favicon')) }}">
    @endif
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#0E8A8F">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <title>{{ \App\Models\Setting::get('app_name') }} — Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v={{ \App\Models\Setting::get('pwa_icon_version', 1) }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}?v={{ \App\Models\Setting::get('pwa_icon_version', 1) }}">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        .custom-scroll::-webkit-scrollbar { width: 8px; height: 8px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col">

    @php
        $loginLogo = \App\Models\Setting::get('login_logo');
        $appName   = \App\Models\Setting::get('app_name') ?: 'Sistem Cuti';
    @endphp

    {{-- Sidebar (Mobile & Desktop) --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-slate-900 text-white flex flex-col z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
        <div class="flex items-center justify-between px-6 h-16 border-b border-slate-800">
            <a href="{{ route('karyawan.dashboard') }}" class="flex items-center gap-3 min-w-0">
                @if($loginLogo)
                    <img src="{{ asset('storage/' . $loginLogo) }}"
                         alt="{{ $appName }}"
                         class="w-9 h-9 object-contain shrink-0">
                @else
                    <div class="w-9 h-9 bg-blue-600 rounded-lg flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                @endif
                <span class="font-semibold tracking-tight truncate">{{ $appName }}</span>
            </a>
            {{-- Tombol Close (Hanya di HP) --}}
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 px-3 py-6 space-y-1">
            <a href="{{ route('karyawan.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-blue-600 text-white font-medium text-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Dashboard
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <div class="flex items-center gap-3 px-2 py-2">
                <div class="w-9 h-9 bg-slate-700 rounded-full flex items-center justify-center text-sm font-semibold overflow-hidden">
                    @if(auth()->user()->foto_profile)
                        <img src="{{ Storage::url(auth()->user()->foto_profile) }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button class="w-full flex items-center gap-2 px-3 py-2 text-sm text-slate-300 hover:text-white hover:bg-slate-800 rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Logout
                </button>
            </form>
        </div>
    </aside>

    {{-- Overlay Latar Belakang (Hanya untuk HP) --}}
    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 z-40 hidden lg:hidden"></div>

    {{-- Main --}}
    <div id="mainWrapper" class="lg:pl-64 flex-1 flex flex-col min-h-screen transition-all duration-300 ease-in-out">
        <header class="bg-white border-b border-slate-200 h-16 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-30">
            <div class="flex items-center gap-3">
                {{-- Tombol Hamburger --}}
                <button onclick="toggleSidebar()" title="Sembunyikan / Tampilkan Sidebar"
                    class="p-2 -ml-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base sm:text-lg font-semibold text-slate-800">Dashboard Karyawan</h1>
                    <p class="text-xs text-slate-500 hidden sm:block">Selamat datang, {{ auth()->user()->name }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 sm:gap-3">
                {{-- Tombol Ajukan Cuti --}}
                <button type="button" onclick="openCutiModal()"
                        class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium px-3 sm:px-4 py-2 rounded-lg transition shadow-sm">
                    <svg class="w-4 h-4 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span class="sm:hidden">Ajukan</span>
                    <span class="hidden sm:inline">Ajukan Cuti</span>
                </button>

                {{-- Ikon Profil --}}
                <a href="{{ route('profile.show') }}" title="Profil Saya"
                   class="w-9 h-9 sm:w-10 sm:h-10 rounded-full overflow-hidden bg-slate-200 flex items-center justify-center hover:ring-2 hover:ring-blue-400 transition">
                    @if(auth()->user()->foto_profile)
                        <img src="{{ Storage::url(auth()->user()->foto_profile) }}" alt="Profil" class="w-full h-full object-cover">
                    @else
                        <span class="text-slate-600 font-semibold text-xs sm:text-sm">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    @endif
                </a>
            </div>
        </header>

        <main class="p-4 lg:p-8 space-y-6 flex-1">
            {{-- Stat Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 lg:gap-6">
                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Sisa Cuti Tahunan</p>
                            <p class="text-3xl font-bold text-slate-800 mt-2">
                                {{ auth()->user()->sisa_cuti_tahunan }}
                                <span class="text-base font-medium text-slate-400">hari</span>
                            </p>
                        </div>
                        <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Cuti Terpakai Bulan Ini</p>
                            <p class="text-3xl font-bold text-slate-800 mt-2">
                                {{ $cutiBulanIni }}
                                <span class="text-base font-medium text-slate-400">hari</span>
                            </p>
                        </div>
                        <div class="w-11 h-11 bg-orange-50 text-orange-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PERMINTAAN MENJADI PENGGANTI CUTI --}}
            @if(isset($permintaanPengganti) && $permintaanPengganti->count() > 0)
            <div class="bg-amber-50/70 rounded-xl border border-amber-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-amber-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-amber-900">Permintaan Menjadi Pengganti Cuti</h2>
                        <p class="text-xs text-amber-700 mt-0.5">Rekan satu site memilih Anda sebagai pengganti cuti</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-200 text-amber-900">
                        {{ $permintaanPengganti->count() }} Menunggu
                    </span>
                </div>
                <div class="divide-y divide-amber-200/70">
                    @foreach($permintaanPengganti as $p)
                        <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white/80">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $p->user->name }}
                                    <span class="text-xs font-normal text-slate-500">({{ $p->site }})</span>
                                </p>
                                <p class="text-xs text-slate-600 mt-0.5">
                                    {{ $p->tanggal_mulai->format('d M Y') }} — {{ $p->tanggal_selesai->format('d M Y') }} ({{ $p->jumlah_hari }} hari)
                                    @if($p->alasan) • Alasan: {{ $p->alasan }} @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form action="{{ route('cuti.approve-pengganti', $p) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition">
                                        Setujui
                                    </button>
                                </form>
                                <form action="{{ route('cuti.reject-pengganti', $p) }}" method="POST" onsubmit="return confirm('Tolak permintaan menjadi pengganti cuti ini?')">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium text-white bg-red-500 hover:bg-red-600 rounded-lg transition">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Riwayat --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
                <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Riwayat Pengajuan</h2>
                        <p class="text-sm text-slate-500 mt-0.5 hidden sm:block">Berdasarkan filter yang dipilih</p>
                    </div>

                    {{-- FORM FILTER --}}
                    <form method="GET" action="{{ route('karyawan.dashboard') }}" class="flex flex-wrap items-center gap-2 text-sm w-full sm:w-auto">
                        <input type="month" name="bulan_month" value="{{ $tahun }}-{{ str_pad($bulan, 2, '0', STR_PAD_LEFT) }}"
                               onchange="document.getElementById('tahunInput').value = this.value.split('-')[0]; document.getElementById('bulanInput').value = this.value.split('-')[1]; this.form.submit();"
                               class="border border-slate-300 rounded-lg px-3 py-1.5 focus:ring-2 focus:ring-blue-500 text-sm w-full sm:w-auto">

                        <input type="hidden" name="tahun" id="tahunInput" value="{{ $tahun }}">
                        <input type="hidden" name="bulan" id="bulanInput" value="{{ $bulan }}">

                        <span class="text-slate-400 hidden sm:block">atau</span>

                        <input type="date" name="tanggal" value="{{ $tanggal }}"
                               onchange="this.form.submit()" class="border border-slate-300 rounded-lg px-3 py-1.5 focus:ring-2 focus:ring-blue-500 text-sm w-full sm:w-auto">

                        @if(request('tanggal') || request('bulan'))
                            <a href="{{ route('karyawan.dashboard') }}" class="text-red-500 hover:text-red-700 text-xs font-medium ml-2 whitespace-nowrap mt-2 sm:mt-0">Reset</a>
                        @endif
                    </form>
                </div>

                {{-- Area scroll tabel --}}
                <div class="custom-scroll overflow-x-auto" style="max-height: 400px;">
                    <table class="w-full text-sm text-left min-w-[600px]">
                        <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide sticky top-0 z-10">
                            <tr>
                                <th class="px-4 sm:px-6 py-3 font-semibold">Tanggal</th>
                                <th class="px-4 sm:px-6 py-3 font-semibold">Durasi</th>
                                <th class="px-4 sm:px-6 py-3 font-semibold">Alasan</th>
                                <th class="px-4 sm:px-6 py-3 font-semibold">Status</th>
                                <th class="px-4 sm:px-6 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($riwayat as $c)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 sm:px-6 py-4 text-slate-700 whitespace-nowrap">
                                        {{ $c->tanggal_mulai->format('d M Y') }} — {{ $c->tanggal_selesai->format('d M Y') }}
                                        @if($c->pengganti)
                                            <div class="text-[11px] text-slate-400 mt-0.5">Pengganti: {{ $c->pengganti->name }}</div>
                                        @endif
                                    </td>

                                    <td class="px-4 sm:px-6 py-4 text-slate-700 whitespace-nowrap">
                                        {{ $c->jumlah_hari }} hari
                                    </td>

                                    <td class="px-4 sm:px-6 py-4 text-slate-600 max-w-[150px] sm:max-w-xs truncate" title="{{ $c->alasan ?? 'Tidak ada alasan' }}">
                                        {{ $c->alasan ?? '-' }}
                                    </td>

                                    <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                        @if($c->status === 'approved')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Disetujui
                                            </span>
                                        @elseif($c->status === 'pending')
                                            @if($c->pengganti_id && $c->status_pengganti === 'pending')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu Pengganti
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Menunggu Admin
                                                </span>
                                            @endif
                                        @elseif($c->status === 'cancelled')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Dibatalkan
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Ditolak
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 sm:px-6 py-4 text-right whitespace-nowrap">
                                        @if($c->status === 'pending')
                                            <form action="{{ route('cuti.cancel', $c) }}" method="POST" class="inline"
                                                  data-confirm="{{ \App\Models\Setting::get('alert_konfirmasi_batal_cuti') ?: 'Apakah Anda yakin ingin membatalkan pengajuan cuti ini? Sisa cuti akan dikembalikan.' }}"
                                                  onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:text-red-700 px-2 py-1 rounded hover:bg-red-50 transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                    Batalkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                        <svg class="w-10 h-10 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        Belum ada pengajuan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($riwayat->hasPages())
                    <div class="px-4 sm:px-6 py-4 border-t border-slate-200">{{ $riwayat->links() }}</div>
                @endif
            </div>
        </main>
    </div>

    {{-- MODAL: Ajukan Cuti (Bertahap) --}}
    <div id="cutiModal" class="fixed inset-0 z-[999] hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-800">Ajukan Cuti</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Sisa cuti Anda: <span class="font-semibold text-blue-600">{{ auth()->user()->sisa_cuti_tahunan }} hari</span></p>
                </div>
                <button type="button" onclick="closeCutiModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form action="{{ route('cuti.store') }}" method="POST" class="p-6 space-y-4" id="cutiForm">
                @csrf

                {{-- 1. Pilih Site --}}
                <div id="stepSite">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">1. Pilih Site</label>
                    <select name="site" id="siteSelect" required onchange="onSiteChange(this.value)"
                            class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                        <option value="">-- Pilih Site --</option>
                        @foreach($sites as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 2. Pilih Karyawan Pengganti --}}
                <div id="stepPengganti" class="hidden">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">2. Pilih Karyawan Pengganti</label>
                    <select name="pengganti_id" id="penggantiSelect" required onchange="onPenggantiChange(this.value)"
                            class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                        <option value="">-- Pilih Karyawan Pengganti --</option>
                    </select>
                </div>

                {{-- 3. Pilih Awal Tanggal Cuti --}}
                <div id="stepMulai" class="hidden">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">3. Tanggal Mulai Cuti</label>
                    <input type="date" name="tanggal_mulai" id="tanggal_mulai" required
                           min="{{ now()->toDateString() }}"
                           onchange="onMulaiChange(this.value)"
                           class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                </div>

                {{-- 4. Pilih Akhir Tanggal Cuti --}}
                <div id="stepSelesai" class="hidden">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">4. Tanggal Selesai Cuti</label>
                    <input type="date" name="tanggal_selesai" id="tanggal_selesai" required
                           onchange="onSelesaiChange(this.value)"
                           class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                </div>

                {{-- 5. Keterangan --}}
                <div id="stepKeterangan" class="hidden">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">5. Keterangan <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <input type="text" name="alasan" id="alasanInput" placeholder="Misal: keperluan keluarga"
                           class="w-full px-3 py-2.5 border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                </div>

                {{-- Tombol Aksi (Muncul setelah langkah 1-4 terisi) --}}
                <div id="stepActions" class="hidden flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeCutiModal()"
                            class="px-4 py-2.5 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        Lanjutkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- POPUP CENTER: Install PWA (HP & Desktop) --}}
    <div id="pwaCenterModal" class="fixed inset-0 z-[1000] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden border border-slate-200 text-center">
            <div class="p-6 space-y-4">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-slate-50 border border-slate-200 p-2 flex items-center justify-center shadow-sm">
                    <img src="{{ asset('icons/icon-192.png') }}" alt="Logo Aplikasi" class="w-full h-full object-contain">
                </div>

                <div class="space-y-1">
                    <h3 class="text-lg font-bold text-slate-800">
                        Install {{ \App\Models\Setting::get('app_name', 'Sistem Cuti') }}
                    </h3>
                    <p id="pwaModalDesc" class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                        Pasang aplikasi agar akses lebih cepat.
                    </p>
                </div>

                <div id="pwaIosHint" class="hidden text-left bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-xl p-3 space-y-1">
                    <p class="font-semibold">Cara install di iPhone / iPad (Safari):</p>
                    <p>1. Ketuk tombol <strong>Share</strong> (ikon kotak panah ke atas) di Safari.</p>
                    <p>2. Pilih <strong>Add to Home Screen</strong> lalu ketuk <strong>Add</strong>.</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                    <button id="btnPwaClose" type="button"
                            class="w-full sm:w-1/2 px-4 py-2.5 text-xs sm:text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                        Nanti Saja
                    </button>
                    <button id="btnPwaConfirmInstall" type="button"
                            class="w-full sm:w-1/2 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-xl shadow-sm transition">
                        Install Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- SweetAlert --}}
    @if(session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: @json(session('success')),
            confirmButtonColor: '#2563eb',
        });
    </script>
    @endif
    @if($errors->any())
    <script>
        Swal.fire({
            icon: 'error',
            title: @json(\App\Models\Setting::get('alert_judul_gagal_cuti') ?: 'Tidak Bisa Mengajukan Cuti'),
            text: @json($errors->first()),
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#dc2626',
        }).then(() => { openCutiModal(); });
    </script>
    @endif
    @if(session('warning'))
    <script>
        Swal.fire({
            icon: 'warning',
            title: @json(\App\Models\Setting::get('alert_judul_batas_bulanan_pas') ?: 'Peringatan Batas Cuti'),
            text: @json(session('warning')),
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#f59e0b',
        });
    </script>
    @endif

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .catch((err) => console.log('SW gagal:', err));
            });
        }

        let deferredPrompt = null;
        const pwaCenterModal = document.getElementById('pwaCenterModal');
        const btnPwaConfirmInstall = document.getElementById('btnPwaConfirmInstall');
        const btnPwaClose = document.getElementById('btnPwaClose');
        const pwaIosHint = document.getElementById('pwaIosHint');
        const pwaModalDesc = document.getElementById('pwaModalDesc');

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const isIosSafari = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;

        function openPwaCenterModal() {
            if (isStandalone || !pwaCenterModal) return;
            pwaCenterModal.classList.remove('hidden');
            pwaCenterModal.classList.add('flex');
        }

        function closePwaCenterModal() {
            if (!pwaCenterModal) return;
            pwaCenterModal.classList.add('hidden');
            pwaCenterModal.classList.remove('flex');
        }

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            if (btnPwaConfirmInstall) {
                btnPwaConfirmInstall.classList.remove('hidden');
            }
            if (pwaIosHint) {
                pwaIosHint.classList.add('hidden');
            }
            setTimeout(() => openPwaCenterModal(), 600);
        });

        // Fallback panduan khusus iPhone/iPad bila belum mode standalone
        window.addEventListener('load', () => {
            if (!isStandalone && isIosSafari) {
                if (btnPwaConfirmInstall) {
                    btnPwaConfirmInstall.classList.add('hidden');
                }
                if (pwaIosHint) {
                    pwaIosHint.classList.remove('hidden');
                }
                if (pwaModalDesc) {
                    pwaModalDesc.textContent = 'Ikuti langkah berikut di Safari untuk menambahkan aplikasi ke layar utama HP.';
                }
                setTimeout(() => openPwaCenterModal(), 800);
            }
        });

        btnPwaConfirmInstall?.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            closePwaCenterModal();
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
        });

        btnPwaClose?.addEventListener('click', () => {
            closePwaCenterModal();
        });

        pwaCenterModal?.addEventListener('click', function (e) {
            if (e.target === this) closePwaCenterModal();
        });

        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;
            closePwaCenterModal();
        });
    </script>

    {{-- Script Modal, Alur Bertahap & Sidebar Toggle --}}
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            const mainWrapper = document.getElementById('mainWrapper');
            const isDesktop = window.innerWidth >= 1024;

            if (isDesktop) {
                const isClosed = sidebar.classList.contains('lg:-translate-x-full');
                if (isClosed) {
                    sidebar.classList.remove('lg:-translate-x-full');
                    sidebar.classList.add('lg:translate-x-0');
                    mainWrapper.classList.add('lg:pl-64');
                    localStorage.setItem('sidebarClosed', 'false');
                } else {
                    sidebar.classList.remove('lg:translate-x-0');
                    sidebar.classList.add('lg:-translate-x-full');
                    mainWrapper.classList.remove('lg:pl-64');
                    localStorage.setItem('sidebarClosed', 'true');
                }
            } else {
                const isOpen = sidebar.classList.contains('translate-x-0');
                if (isOpen) {
                    sidebar.classList.remove('translate-x-0');
                    sidebar.classList.add('-translate-x-full');
                    overlay.classList.add('hidden');
                } else {
                    sidebar.classList.remove('-translate-x-full');
                    sidebar.classList.add('translate-x-0');
                    overlay.classList.remove('hidden');
                }
            }
        }

        // Pulihkan status sidebar di Desktop saat halaman di-refresh
        document.addEventListener('DOMContentLoaded', () => {
            if (window.innerWidth >= 1024 && localStorage.getItem('sidebarClosed') === 'true') {
                const sidebar = document.getElementById('sidebar');
                const mainWrapper = document.getElementById('mainWrapper');
                sidebar.classList.remove('lg:translate-x-0');
                sidebar.classList.add('lg:-translate-x-full');
                mainWrapper.classList.remove('lg:pl-64');
            }
        });

        // Tutup overlay otomatis jika layar diperbesar dari HP ke Desktop
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                document.getElementById('overlay')?.classList.add('hidden');
            }
        });

        function resetCutiFlow() {
            document.getElementById('cutiForm')?.reset();
            const select = document.getElementById('penggantiSelect');
            if (select) {
                select.innerHTML = '<option value="">-- Pilih Karyawan Pengganti --</option>';
            }
            ['stepPengganti', 'stepMulai', 'stepSelesai', 'stepKeterangan', 'stepActions'].forEach(id => {
                document.getElementById(id)?.classList.add('hidden');
            });
        }

        async function onSiteChange(site) {
            const stepPengganti = document.getElementById('stepPengganti');
            const select = document.getElementById('penggantiSelect');

            ['stepMulai', 'stepSelesai', 'stepKeterangan', 'stepActions'].forEach(id => {
                document.getElementById(id)?.classList.add('hidden');
            });
            document.getElementById('tanggal_mulai').value = '';
            document.getElementById('tanggal_selesai').value = '';

            if (!site) {
                stepPengganti.classList.add('hidden');
                return;
            }

            stepPengganti.classList.remove('hidden');
            select.innerHTML = '<option value="">Memuat daftar karyawan...</option>';

            try {
                const res = await fetch(`{{ route('cuti.karyawan-by-site') }}?site=${encodeURIComponent(site)}`);
                const data = await res.json();

                if (!data.length) {
                    select.innerHTML = '<option value="">Tidak ada karyawan lain di site ini</option>';
                    return;
                }

                select.innerHTML = '<option value="">-- Pilih Karyawan Pengganti --</option>' +
                    data.map(u => `<option value="${u.id}">${u.name}</option>`).join('');
            } catch (e) {
                select.innerHTML = '<option value="">Gagal memuat data karyawan</option>';
            }
        }

        function onPenggantiChange(val) {
            const stepMulai = document.getElementById('stepMulai');
            if (val) {
                stepMulai.classList.remove('hidden');
            } else {
                ['stepMulai', 'stepSelesai', 'stepKeterangan', 'stepActions'].forEach(id => {
                    document.getElementById(id)?.classList.add('hidden');
                });
            }
        }

        function onMulaiChange(val) {
            const stepSelesai = document.getElementById('stepSelesai');
            const selesaiInput = document.getElementById('tanggal_selesai');

            if (val) {
                selesaiInput.min = val;
                if (selesaiInput.value && selesaiInput.value < val) {
                    selesaiInput.value = '';
                    document.getElementById('stepKeterangan').classList.add('hidden');
                    document.getElementById('stepActions').classList.add('hidden');
                }
                stepSelesai.classList.remove('hidden');
            } else {
                ['stepSelesai', 'stepKeterangan', 'stepActions'].forEach(id => {
                    document.getElementById(id)?.classList.add('hidden');
                });
            }
        }

        function onSelesaiChange(val) {
            const stepKeterangan = document.getElementById('stepKeterangan');
            const stepActions = document.getElementById('stepActions');

            if (val) {
                stepKeterangan.classList.remove('hidden');
                stepActions.classList.remove('hidden');
            } else {
                stepKeterangan.classList.add('hidden');
                stepActions.classList.add('hidden');
            }
        }

        function openCutiModal() {
            resetCutiFlow();
            const modal = document.getElementById('cutiModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeCutiModal() {
            const modal = document.getElementById('cutiModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }
        }

        document.getElementById('cutiModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeCutiModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCutiModal();
                closePwaCenterModal();
            }
        });

        document.getElementById('cutiForm')?.addEventListener('submit', function(e) {
            const sisaCuti = {{ auth()->user()->sisa_cuti_tahunan }};
            const alertHabis = @json(\App\Models\Setting::get('alert_cuti_habis') ?: 'Sisa cuti Anda habis.');
            const alertTanggalTidakValid = @json(\App\Models\Setting::get('alert_tanggal_tidak_valid') ?: 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
            const alertMelebihiSisa = @json(\App\Models\Setting::get('alert_melebihi_sisa') ?: 'Durasi cuti Anda {durasi} hari, sedangkan sisa cuti Anda hanya {sisa} hari.');
            const mulai = document.getElementById('tanggal_mulai').value;
            const selesai = document.getElementById('tanggal_selesai').value;

            if (!mulai || !selesai) return;

            const tglMulai = new Date(mulai);
            const tglSelesai = new Date(selesai);

            if (tglSelesai < tglMulai) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Tanggal Tidak Valid', text: alertTanggalTidakValid, confirmButtonColor: '#f59e0b' });
                return;
            }

            const diffTime = Math.abs(tglSelesai - tglMulai);
            const durasi = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

            if (sisaCuti <= 0) {
                e.preventDefault();
                Swal.fire({ icon: 'error', title: 'Cuti Habis', text: alertHabis, confirmButtonColor: '#dc2626' });
                return;
            }

            if (durasi > sisaCuti) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Melebihi Sisa Cuti',
                    text: alertMelebihiSisa.replace('{durasi}', durasi).replace('{sisa}', sisaCuti),
                    confirmButtonColor: '#dc2626'
                });
                return;
            }
        });
    </script>
</body>
</html>