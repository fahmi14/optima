<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - OPTIMA 3307 BPS Kabupaten Wonosobo</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f5f7fa',
                            100: '#ebeff5',
                            200: '#d7e0ec',
                            500: '#475569',
                            800: '#1e293b',
                            900: '#0f172a',
                        },
                        sage: {
                            50: '#f4f7f5',
                            100: '#e5ece7',
                            200: '#cbdad0',
                            500: '#52796f',
                            600: '#354f52',
                            700: '#2f3e46',
                        },
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background-color: #F8FAFC; color: #334155; }
        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94A3B8; }
        .pastel-card {
            background-color: #FFFFFF;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.02), 0 1px 2px -1px rgba(0, 0, 0, 0.03);
            border-radius: 1.25rem;
        }
        /* Animasi Fade In On Scroll */
        .reveal-on-scroll {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1), transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        .reveal-on-scroll.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        .reveal-fade-only {
            opacity: 0;
            transition: opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity;
        }
        .reveal-fade-only.is-visible {
            opacity: 1;
        }
        @media (prefers-reduced-motion: reduce) {
            .reveal-on-scroll, .reveal-fade-only {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
        }
        /* Tema Pastel Kalem & Lega untuk Semua Datepicker (Flatpickr) */
        .flatpickr-calendar {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
            border-radius: 1.25rem !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 20px 40px -12px rgba(15, 23, 42, 0.14) !important;
            padding: 0.85rem !important;
            background: #ffffff !important;
            width: 336px !important;
            box-sizing: border-box !important;
            z-index: 9999 !important;
        }
        .flatpickr-innerContainer,
        .flatpickr-rContainer,
        .flatpickr-weekdays,
        .flatpickr-weekdaycontainer,
        .flatpickr-days,
        .dayContainer {
            width: 100% !important;
            min-width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }
        .flatpickr-months {
            padding-bottom: 0.5rem !important;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 0.5rem;
        }
        .flatpickr-current-month {
            font-size: 0.85rem !important;
            font-weight: 700 !important;
            color: #1e293b !important;
        }
        .flatpickr-weekdays {
            margin-bottom: 0.25rem;
        }
        span.flatpickr-weekday {
            font-size: 0.7rem !important;
            font-weight: 700 !important;
            color: #94a3b8 !important;
            text-transform: uppercase;
            flex: 1 0 14.2857% !important;
            max-width: 14.2857% !important;
        }
        .flatpickr-day {
            border-radius: 0.75rem !important;
            font-size: 0.78rem !important;
            font-weight: 600 !important;
            color: #334155 !important;
            height: 36px !important;
            line-height: 36px !important;
            margin: 1px 0 !important;
            flex: 1 0 14.2857% !important;
            max-width: 14.2857% !important;
            transition: all 0.15s ease;
        }
        .flatpickr-day:hover {
            background: #f0f9ff !important;
            border-color: #bae6fd !important;
            color: #0369a1 !important;
        }
        .flatpickr-day.today {
            background: #fef3c7 !important;
            border-color: #fde68a !important;
            color: #92400e !important;
        }
        .flatpickr-day.selected,
        .flatpickr-day.selected:hover {
            background: #e0f2fe !important;
            border-color: #7dd3fc !important;
            color: #0c4a6e !important;
            font-weight: 700 !important;
        }
        .flatpickr-day.flatpickr-disabled,
        .flatpickr-day.prevMonthDay,
        .flatpickr-day.nextMonthDay {
            color: #cbd5e1 !important;
        }
        /* MonthSelect Plugin Pastel */
        .flatpickr-monthSelect-months {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 0.45rem !important;
            padding: 0.25rem 0 !important;
        }
        .flatpickr-monthSelect-month {
            border-radius: 0.75rem !important;
            padding: 0.55rem 0.4rem !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            color: #334155 !important;
            border: 1px solid #f1f5f9 !important;
            background: #f8fafc !important;
            margin: 0 !important;
            width: 100% !important;
            transition: all 0.15s ease;
        }
        .flatpickr-monthSelect-month:hover {
            background: #f0f9ff !important;
            border-color: #bae6fd !important;
            color: #0369a1 !important;
        }
        /* Tanggal Merah (Sabtu, Minggu, Libur Nasional & Cuti Bersama) */
        .flatpickr-day.optima-weekend {
            color: #e11d48 !important;
            background: #fff1f2 !important;
        }
        .flatpickr-day.optima-holiday {
            color: #be123c !important;
            background: #ffe4e6 !important;
            border-color: #fecdd3 !important;
            font-weight: 700 !important;
        }
        .flatpickr-day.optima-holiday.selected,
        .flatpickr-day.optima-weekend.selected {
            background: #1e293b !important;
            color: #ffffff !important;
            border-color: #1e293b !important;
        }
        .flatpickr-monthSelect-month.selected {
            background: #e0f2fe !important;
            border-color: #7dd3fc !important;
            color: #0c4a6e !important;
            font-weight: 700 !important;
        }
        .optima-date-alt {
            background-color: #f8fafc !important;
            cursor: pointer !important;
        }
        .optima-date-alt:hover {
            background-color: #f0f9ff !important;
            border-color: #bae6fd !important;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
    @stack('styles')
</head>
<body class="h-full flex overflow-hidden bg-[#F8FAFC] text-slate-700 antialiased" x-data="{ sidebarOpen: false }">

    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-30 lg:hidden transition-opacity"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-68 bg-white border-r border-slate-200/70 flex flex-col shrink-0 transition-transform duration-200 ease-in-out lg:static lg:translate-x-0">
        <!-- Brand -->
        <div class="min-h-[76px] py-4 flex items-center justify-between px-6 border-b border-slate-100">
            <div class="flex items-center gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-slate-800 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </div>
                <div>
                    <span class="font-bold text-slate-800 tracking-tight text-sm block leading-none">OPTIMA 3307</span>
                    <span class="text-[11px] text-slate-400 font-medium tracking-wide block mt-1.5">BPS Kab. Wonosobo</span>
                </div>
            </div>
            <button @click="sidebarOpen = false" class="lg:hidden p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Nav -->
        <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-6">
            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Utama</p>
                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="layout-grid" class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('kalender.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('kalender.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="calendar" class="w-4 h-4 {{ request()->routeIs('kalender.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Kalender Pekerjaan</span>
                    </a>

                    <a href="{{ route('tugas-saya.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('tugas-saya.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="check-square" class="w-4 h-4 {{ request()->routeIs('tugas-saya.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Tugas Saya</span>
                    </a>

                    <a href="{{ route('daftar-pekerjaan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('daftar-pekerjaan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="clipboard-list" class="w-4 h-4 {{ request()->routeIs('daftar-pekerjaan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Daftar Pekerjaan</span>
                    </a>
                </div>
            </div>

            @if(auth()->user()->hasAnyRole(['admin', 'katim', 'keuangan']))
            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Kegiatan &amp; SPJ</p>
                <div class="space-y-1">
                    @if(auth()->user()->hasAnyRole(['admin', 'katim']))
                    <a href="{{ route('rencana-kegiatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('rencana-kegiatan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="calendar-range" class="w-4 h-4 {{ request()->routeIs('rencana-kegiatan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Rencana Kegiatan</span>
                    </a>
                    <a href="{{ route('kegiatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('kegiatan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="folder-kanban" class="w-4 h-4 {{ request()->routeIs('kegiatan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Kegiatan &amp; Penugasan</span>
                    </a>
                    @endif

                    <a href="{{ route('transport.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('transport.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="receipt" class="w-4 h-4 {{ request()->routeIs('transport.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Transport &amp; SPJ</span>
                    </a>

                    <a href="{{ route('matriks.alokasi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('matriks.alokasi.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="grid-3x3" class="w-4 h-4 {{ request()->routeIs('matriks.alokasi.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Matriks Alokasi Petugas</span>
                    </a>
                </div>
            </div>
            @endif

            @if(auth()->user()->hasAnyRole(['admin', 'katim', 'keuangan', 'organik', 'pimpinan']))
            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Administrasi</p>
                <div class="space-y-1">
                    <a href="{{ route('administrasi.no-surat.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('administrasi.no-surat.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="file-text" class="w-4 h-4 {{ request()->routeIs('administrasi.no-surat.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>No Surat</span>
                    </a>
                    <a href="{{ route('administrasi.landasan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('administrasi.landasan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="scale" class="w-4 h-4 {{ request()->routeIs('administrasi.landasan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Landasan</span>
                    </a>
                    <a href="{{ route('administrasi.surat.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('administrasi.surat.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="files" class="w-4 h-4 {{ request()->routeIs('administrasi.surat.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Surat</span>
                    </a>
                    <a href="{{ route('administrasi.pendukung.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('administrasi.pendukung.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="folder-plus" class="w-4 h-4 {{ request()->routeIs('administrasi.pendukung.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Pendukung</span>
                    </a>
                </div>
            </div>
            @endif

            @if(auth()->user()->hasRole('admin'))
            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Master Data &amp; Konfigurasi</p>
                <div class="space-y-1">
                    <a href="{{ route('pegawai.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('pegawai.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="user-check" class="w-4 h-4 {{ request()->routeIs('pegawai.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Data Pegawai</span>
                    </a>
                    <a href="{{ route('mitra.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('mitra.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="users" class="w-4 h-4 {{ request()->routeIs('mitra.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Data Mitra KEPKA</span>
                    </a>
                    <a href="{{ route('tim.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('tim.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="briefcase" class="w-4 h-4 {{ request()->routeIs('tim.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Tim Kerja</span>
                    </a>
                    <a href="{{ route('master.wilayah.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('master.wilayah.*') || request()->routeIs('kecamatan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="map" class="w-4 h-4 {{ request()->routeIs('master.wilayah.*') || request()->routeIs('kecamatan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Master Wilayah</span>
                    </a>
                    <a href="{{ route('master.transport.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('master.transport.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="car" class="w-4 h-4 {{ request()->routeIs('master.transport.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Master Transport</span>
                    </a>
                    <a href="{{ route('pengaturan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('pengaturan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="settings" class="w-4 h-4 {{ request()->routeIs('pengaturan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>SBML &amp; Jam Kerja</span>
                    </a>
                    <a href="{{ route('hari-libur.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('hari-libur.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="calendar-off" class="w-4 h-4 {{ request()->routeIs('hari-libur.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Hari Libur &amp; Cuti</span>
                    </a>
                </div>
            </div>
            @endif
        </nav>

        <!-- Footer User -->
        <div class="p-4 border-t border-slate-100">
            <div class="flex items-center gap-3 p-2.5 bg-slate-50/80 rounded-2xl border border-slate-100">
                <div class="w-8.5 h-8.5 rounded-xl bg-slate-800 text-white flex items-center justify-center text-xs font-bold shrink-0 shadow-2xs">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[10px] text-slate-400 truncate mt-0.5">{{ auth()->user()->roleLabel() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" title="Keluar" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Topbar -->
        <header class="min-h-[76px] py-4 bg-white border-b border-slate-200/70 flex items-center justify-between px-6 sm:px-10 shrink-0">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 -ml-2 text-slate-500 hover:text-slate-800 rounded-xl hover:bg-slate-100">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="flex items-center gap-2.5 text-xs text-slate-500">
                    <span class="hidden sm:inline hover:text-slate-700 font-medium">OPTIMA 3307</span>
                    <span class="hidden sm:inline text-slate-300">/</span>
                    <span class="text-slate-800 font-bold">@yield('title', 'Dashboard')</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/70">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ auth()->user()->roleLabel() }}
                </span>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 overflow-y-auto p-6 sm:p-8 lg:p-10">
            <div class="max-w-7xl mx-auto space-y-7">
                @if(session('success'))
                    <div class="flex items-center justify-between px-5 py-3.5 text-xs bg-emerald-50/80 border border-emerald-200 text-emerald-800 rounded-2xl shadow-2xs">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                            <span class="font-semibold">{{ session('success') }}</span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 p-1"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="flex items-center justify-between px-5 py-3.5 text-xs bg-rose-50/80 border border-rose-200 text-rose-800 rounded-2xl shadow-2xs">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                            <span class="font-semibold">{{ session('error') }}</span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 p-1"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                    </div>
                @endif

                @if(session('import_report'))
                    @php $rep = session('import_report'); @endphp
                    <div class="p-5 text-xs bg-white border border-slate-200 rounded-2xl shadow-xs space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800 text-sm">{{ $rep['title'] }}</span>
                            <button onclick="this.parentElement.parentElement.remove()" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                        </div>
                        <p class="text-emerald-700 font-semibold">Berhasil diproses: {{ $rep['success_count'] }} baris.</p>
                        @if(!empty($rep['errors']))
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 space-y-1.5">
                                <p class="font-semibold">Baris gagal / dilewati ({{ count($rep['errors']) }}):</p>
                                <ul class="list-disc pl-5 space-y-0.5 max-h-40 overflow-y-auto">
                                    @foreach($rep['errors'] as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-5 text-xs bg-rose-50/80 border border-rose-200 text-rose-800 rounded-2xl space-y-1.5 shadow-2xs">
                        <div class="font-bold flex items-center gap-2 text-rose-900 mb-1">
                            <i data-lucide="alert-octagon" class="w-4 h-4 text-rose-600"></i>
                            Terdapat kesalahan input:
                        </div>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>

            <footer class="max-w-7xl mx-auto mt-14 pt-8 border-t border-slate-200/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} OPTIMA 3307 &mdash; Optimalisasi Penugasan Tim Kerja &amp; Manajemen Administrasi</p>
                <p class="font-medium text-slate-500">BPS Kabupaten Wonosobo</p>
            </footer>
        </main>
    </div>

    @include('components.chat-widget')
    @include('components.confirm-modal')

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/index.js"></script>
    <script>
        window.OPTIMA_HOLIDAYS = @json(\Illuminate\Support\Facades\Schema::hasTable('hari_liburs') ? \App\Models\HariLibur::mapByDate() : []);

        const DATE_RANGE_PAIRS = {
            'tgl_mulai': 'tgl_selesai',
            'tgl_mulai_tahapan': 'deadline_tahapan',
            'tanggal_mulai': 'tanggal_selesai',
            'start_date': 'end_date',
        };
        const XMODEL_RANGE_PAIRS = {
            'translokModal.rangeStart': 'translokModal.rangeEnd',
            'pmlTranslokModal.rangeStart': 'pmlTranslokModal.rangeEnd',
        };

        function syncDateRangeEnd(startEl, dateStr) {
            if (!startEl || !dateStr) return;
            const name = startEl.getAttribute('name');
            const xModel = startEl.getAttribute('x-model');
            const scope = startEl.closest('form') || startEl.closest('.grid') || startEl.parentElement?.parentElement || document;
            let endEl = null;

            if (name && DATE_RANGE_PAIRS[name]) {
                endEl = scope.querySelector(`[name="${DATE_RANGE_PAIRS[name]}"]`);
            } else if (xModel && XMODEL_RANGE_PAIRS[xModel]) {
                endEl = scope.querySelector(`[x-model="${XMODEL_RANGE_PAIRS[xModel]}"]`);
            }

            if (!endEl) return;
            if (endEl._flatpickr) {
                endEl._flatpickr.setDate(dateStr, true);
            } else {
                endEl.value = dateStr;
                endEl.dispatchEvent(new Event('input', { bubbles: true }));
                endEl.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function initPastelDatepicker(el) {
            if (!el || el._flatpickr || el.dataset.fpSkip === 'true') return;
            const origClass = (el.getAttribute('class') || 'w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold').trim();
            const isMonth = el.getAttribute('type') === 'month';

            const options = {
                locale: 'id',
                disableMobile: true,
                allowInput: false,
                defaultDate: el.value || null,
                onChange(selectedDates, dateStr) {
                    el.value = dateStr;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                    if (!isMonth && dateStr) {
                        syncDateRangeEnd(el, dateStr);
                    }
                    if (isMonth && el.form && el.getAttribute('onchange')) {
                        el.form.submit();
                    }
                },
                onDayCreate(dObj, dStr, fp, dayElem) {
                    if (isMonth || !dayElem.dateObj) return;
                    const dt = dayElem.dateObj;
                    const dow = dt.getDay();
                    const y = dt.getFullYear();
                    const m = String(dt.getMonth() + 1).padStart(2, '0');
                    const d = String(dt.getDate()).padStart(2, '0');
                    const key = `${y}-${m}-${d}`;
                    const hol = window.OPTIMA_HOLIDAYS ? window.OPTIMA_HOLIDAYS[key] : null;
                    if (hol) {
                        dayElem.classList.add('optima-holiday');
                        const prefix = hol.jenis === 'cuti_bersama' ? 'Cuti Bersama' : 'Libur Nasional';
                        dayElem.title = `${prefix}: ${hol.nama}`;
                    } else if (dow === 0 || dow === 6) {
                        dayElem.classList.add('optima-weekend');
                        dayElem.title = dow === 0 ? 'Hari Libur (Minggu)' : 'Hari Libur (Sabtu)';
                    }
                }
            };

            if (isMonth && typeof monthSelectPlugin !== 'undefined') {
                options.plugins = [
                    new monthSelectPlugin({
                        shorthand: true,
                        dateFormat: 'Y-m',
                        altFormat: 'F Y',
                    })
                ];
                options.altInput = true;
                options.altInputClass = origClass + ' optima-date-alt min-w-[130px]';
            } else {
                options.dateFormat = 'Y-m-d';
                options.altInput = true;
                options.altFormat = 'd M Y';
                options.altInputClass = origClass + ' optima-date-alt';
                options.minDate = el.getAttribute('min') || null;
                options.maxDate = el.getAttribute('max') || null;
            }

            const fp = flatpickr(el, options);
            if (fp.altInput) {
                fp.altInput.placeholder = el.getAttribute('placeholder') || (isMonth ? 'Pilih bulan...' : 'Pilih tanggal...');
            }

            if (!isMonth) {
                const attrObs = new MutationObserver(() => {
                    fp.set('minDate', el.getAttribute('min') || null);
                    fp.set('maxDate', el.getAttribute('max') || null);
                });
                attrObs.observe(el, { attributes: true, attributeFilter: ['min', 'max'] });

                el.addEventListener('change', () => {
                    const cur = fp.selectedDates[0] ? fp.formatDate(fp.selectedDates[0], 'Y-m-d') : '';
                    if (el.value !== cur) {
                        fp.setDate(el.value || null, false);
                    }
                });
            }
        }

        function scanPastelDatepickers(root = document) {
            root.querySelectorAll('input[type="date"], input[type="month"]').forEach(initPastelDatepicker);
        }

        function initScrollReveals() {
            const targets = document.querySelectorAll('.reveal-on-scroll, .reveal-fade-only');
            if (!targets.length) return;

            if (!('IntersectionObserver' in window)) {
                targets.forEach(el => el.classList.add('is-visible'));
                return;
            }

            const scrollRoot = document.querySelector('main');
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    const el = entry.target;
                    const delay = Number(el.dataset.revealDelay || 0);
                    if (delay > 0) {
                        el.style.transitionDelay = delay + 'ms';
                    }
                    el.classList.add('is-visible');
                    obs.unobserve(el);
                });
            }, {
                root: scrollRoot || null,
                threshold: 0.04,
                rootMargin: '0px 0px -16px 0px',
            });

            targets.forEach(el => observer.observe(el));
        }

        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
            scanPastelDatepickers();
            initScrollReveals();
            const domObs = new MutationObserver((mutations) => {
                for (const m of mutations) {
                    m.addedNodes.forEach(node => {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches('input[type="date"], input[type="month"]')) {
                                initPastelDatepicker(node);
                            } else if (node.querySelectorAll) {
                                scanPastelDatepickers(node);
                            }
                        }
                    });
                }
            });
            domObs.observe(document.body, { childList: true, subtree: true });
        });
    </script>
    @stack('scripts')
</body>
</html>
