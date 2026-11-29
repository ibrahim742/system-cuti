<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if(\App\Models\Setting::get('favicon'))
    <link rel="icon" type="image/png" href="{{ Storage::url(\App\Models\Setting::get('favicon')) }}">
    @endif
    <title>{{ \App\Models\Setting::get('app_name') }} — @yield('title', 'Super Admin')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', system-ui, sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col">

    @php
        $loginLogo = \App\Models\Setting::get('login_logo');
        $appName   = \App\Models\Setting::get('app_name') ?: 'Sistem Cuti';
    @endphp

    {{-- Overlay Latar Belakang (Hanya untuk HP) --}}
    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 z-40 hidden lg:hidden"></div>

    {{-- Sidebar (Mobile & Desktop) --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-slate-900 text-white flex flex-col z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
        <div class="flex flex-col h-full w-full">
            <div class="flex items-center justify-between px-6 h-16 border-b border-slate-800">
                <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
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
                {{-- Tombol Close Sidebar (Hanya di HP) --}}
                <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 px-3 py-6 space-y-1 overflow-y-auto">
                <a href="{{ route('super-admin.dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition
                          {{ request()->routeIs('super-admin.dashboard') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    Dashboard
                </a>
                <a href="{{ route('super-admin.users.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition
                          {{ request()->routeIs('super-admin.users.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    Kelola Akun
                </a>
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition
                          {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Persetujuan Cuti
                </a>
                <a href="{{ route('super-admin.arsip.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition
                          {{ request()->routeIs('super-admin.arsip.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Arsip PDF
                </a>
                <a href="{{ route('super-admin.settings.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium text-sm transition
                          {{ request()->routeIs('super-admin.settings.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Pengaturan
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800 shrink-0">
                <div class="flex items-center gap-3 px-2 py-2">
                    <div class="w-9 h-9 bg-slate-700 rounded-full flex items-center justify-center text-sm font-semibold">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-400 truncate">Super Admin</p>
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
        </div>
    </aside>

    {{-- Main Content --}}
    <div id="mainWrapper" class="lg:pl-64 flex-1 flex flex-col min-h-screen transition-all duration-300 ease-in-out">
        <header class="bg-white border-b border-slate-200 h-16 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-30">
            <div class="flex items-center gap-3">
                {{-- Tombol Hamburger (Hanya di HP) --}}
                <button onclick="toggleSidebar()" title="Sembunyikan / Tampilkan Sidebar"
                    class="p-2 -ml-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base sm:text-lg font-semibold text-slate-800">@yield('page-title', 'Super Admin')</h1>
                    {{-- Subjudul disembunyikan di HP --}}
                    <p class="text-xs text-slate-500 hidden sm:block">@yield('page-subtitle', '')</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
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
            {{-- Notifikasi SweetAlert --}}
            @if(session('success'))
            <script>
                Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')), confirmButtonColor: '#2563eb' });
            </script>
            @endif
            @if($errors->any())
            <script>
                Swal.fire({ icon: 'error', title: 'Gagal', text: @json($errors->first()), confirmButtonColor: '#dc2626' });
            </script>
            @endif

            {{-- Alert Box (Tampil di halaman jika ada error) --}}
            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        // Toggle Sidebar HP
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
    </script>

    @stack('scripts')
</body>
</html>