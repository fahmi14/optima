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
        }
        .reveal-on-scroll.is-visible {
            opacity: 1;
            transform: none;
        }
        .reveal-fade-only {
            opacity: 0;
            transition: opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity;
        }
        .reveal-fade-only.is-visible {
            opacity: 1;
        }

        /* =====================================================================
         * OPTIMA Global Motion & UI/UX Design System (9 Principles, 60fps GPU)
         * ===================================================================== */
        :root {
            --ease-organic: cubic-bezier(0.22, 1, 0.36, 1);
            --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        /* 2. Fitts's Law: Accessible touch/click targets & tactile press */
        .optima-cta-primary,
        button[type="submit"]:not(.w-6):not(.w-7):not(.w-8):not(.p-1):not(.p-1\.5):not(.p-2) {
            min-height: 40px;
            transition: transform 0.18s var(--ease-organic), background-color 0.2s ease, box-shadow 0.22s var(--ease-organic);
        }
        .optima-cta-primary:active,
        button:active:not(:disabled),
        a.inline-flex:active {
            transform: scale(0.975);
        }

        /* 3. Doherty Threshold (<400ms): Instant shimmer skeleton & optimistic feedback */
        @keyframes optimaShimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        .optima-skeleton {
            position: relative;
            overflow: hidden;
            background-color: #f1f5f9;
            border-radius: 0.75rem;
        }
        .optima-skeleton::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.75), transparent);
            animation: optimaShimmer 1.2s var(--ease-organic) infinite;
        }

        /* 4. Stage the Focus: Staggered entrance (35ms steps) */
        @keyframes optimaStageIn {
            from {
                opacity: 0;
                transform: translateY(10px) scale(0.988);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        .optima-stagger > * {
            animation: optimaStageIn 0.38s var(--ease-organic) backwards;
        }
        .optima-stagger > *:nth-child(1) { animation-delay: 0ms; }
        .optima-stagger > *:nth-child(2) { animation-delay: 35ms; }
        .optima-stagger > *:nth-child(3) { animation-delay: 70ms; }
        .optima-stagger > *:nth-child(4) { animation-delay: 105ms; }
        .optima-stagger > *:nth-child(5) { animation-delay: 140ms; }
        .optima-stagger > *:nth-child(6) { animation-delay: 175ms; }
        .optima-stagger > *:nth-child(n+7) { animation-delay: 210ms; }

        /* 5. Expand the Same Element: Spatial modal morphing */
        @keyframes optimaModalMorph {
            from {
                opacity: 0;
                transform: scale(0.94) translateY(10px);
                filter: blur(2px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
                filter: blur(0);
            }
        }
        div.fixed.inset-0 > div.bg-white.rounded-3xl,
        div.fixed.inset-0 > div.bg-white.rounded-2xl {
            animation: optimaModalMorph 0.28s var(--ease-organic) backwards;
        }

        /* 6. Reveal with Masks: Clip-path curtain reveal */
        @keyframes optimaMaskReveal {
            from {
                opacity: 0;
                clip-path: inset(0 0 100% 0);
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                clip-path: inset(0 0 0% 0);
                transform: translateY(0);
            }
        }
        .optima-mask-reveal {
            animation: optimaMaskReveal 0.42s var(--ease-organic) both;
            will-change: clip-path, transform, opacity;
        }

        /* 7. Crossfade Icons with Blur */
        .optima-icon-blur-enter {
            transition: opacity 0.22s var(--ease-organic), transform 0.26s var(--ease-spring), filter 0.22s var(--ease-organic);
        }
        .optima-icon-blur-hidden {
            opacity: 0;
            transform: scale(0.78);
            filter: blur(4px);
            pointer-events: none;
        }
        .optima-icon-blur-visible {
            opacity: 1;
            transform: scale(1);
            filter: blur(0);
        }

        /* 8. Pulse to Confirm: Tactile scale-pulse + subtle ring */
        @keyframes optimaPulseConfirm {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.35); }
            45% { transform: scale(1.045); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        .is-pulse-confirm {
            animation: optimaPulseConfirm 0.42s var(--ease-spring);
        }

        /* 9. Rubber Band Past the Edge: Spring overscroll physics */
        .optima-spring-scroll {
            overscroll-behavior-y: contain;
            transition: transform 0.38s var(--ease-spring);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
            .reveal-on-scroll, .reveal-fade-only, .optima-mask-reveal, .optima-stagger > * {
                opacity: 1 !important;
                transform: none !important;
                clip-path: none !important;
                filter: none !important;
                transition: none !important;
                animation: none !important;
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
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 0.35rem !important;
            padding-bottom: 0.6rem !important;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 0.5rem;
        }
        .flatpickr-months .flatpickr-month {
            height: auto !important;
            min-height: 34px !important;
            overflow: visible !important;
            flex: 1 1 auto !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            position: static !important;
            height: 30px !important;
            width: 30px !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 0.65rem !important;
            flex-shrink: 0 !important;
            transition: background-color 0.15s ease;
        }
        .flatpickr-months .flatpickr-prev-month:hover,
        .flatpickr-months .flatpickr-next-month:hover {
            background: #f1f5f9 !important;
        }
        .flatpickr-current-month {
            position: static !important;
            left: auto !important;
            width: auto !important;
            height: auto !important;
            padding: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.4rem !important;
            font-size: 0.85rem !important;
            font-weight: 700 !important;
            color: #1e293b !important;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months {
            height: 30px !important;
            min-height: 30px !important;
            width: auto !important;
            margin: 0 !important;
            padding: 0.15rem 1.75rem 0.15rem 0.65rem !important;
            font-size: 0.78rem !important;
            font-weight: 700 !important;
            line-height: 1.2 !important;
            border-radius: 0.65rem !important;
            border: 1px solid #e2e8f0 !important;
            background-color: #f8fafc !important;
            color: #1e293b !important;
            box-sizing: border-box !important;
        }
        .flatpickr-current-month .numInputWrapper {
            width: 4.35rem !important;
            height: 30px !important;
            display: inline-flex !important;
            align-items: center !important;
        }
        .flatpickr-current-month input.cur-year {
            height: 30px !important;
            padding: 0.15rem 0.45rem !important;
            font-size: 0.78rem !important;
            font-weight: 700 !important;
            line-height: 1.2 !important;
            border-radius: 0.65rem !important;
            border: 1px solid #e2e8f0 !important;
            background-color: #f8fafc !important;
            color: #1e293b !important;
            box-sizing: border-box !important;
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

        /* Custom Pastel Dropdown (seragam seperti Filter Bulan Rencana Kegiatan) */
        .optima-select-native {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
            pointer-events: none !important;
        }
        .optima-select-menu {
            position: fixed;
            z-index: 9999;
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 1rem;
            box-shadow: 0 12px 30px -6px rgba(15, 23, 42, 0.14), 0 4px 10px -2px rgba(15, 23, 42, 0.06);
            padding: 0.375rem;
            max-height: 18rem;
            overflow-y: auto;
            opacity: 0;
            transform: translateY(-4px) scale(0.97);
            transition: opacity 0.15s ease, transform 0.15s ease;
        }
        .optima-select-menu.is-open {
            opacity: 1;
            transform: translateY(0) scale(1);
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
        <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-6 optima-spring-scroll">
            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Utama</p>
                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="layout-grid" class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('kegiatan-saya.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('kegiatan-saya.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="briefcase" class="w-4 h-4 {{ request()->routeIs('kegiatan-saya.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Hasil Lapangan</span>
                    </a>

                    <a href="{{ route('kalender.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('kalender.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="calendar" class="w-4 h-4 {{ request()->routeIs('kalender.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Kalender Pekerjaan</span>
                    </a>

                    <a href="{{ route('misi-lapangan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('misi-lapangan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="compass" class="w-4 h-4 {{ request()->routeIs('misi-lapangan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Misi Lapangan</span>
                    </a>

                    <a href="{{ route('aplikasi-android.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('aplikasi-android.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="smartphone" class="w-4 h-4 {{ request()->routeIs('aplikasi-android.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Aplikasi Android</span>
                    </a>
                </div>
            </div>

            @if(auth()->user()->hasAnyRole(['admin', 'katim', 'keuangan']))
            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Kegiatan &amp; SPJ</p>
                <div class="space-y-1">
                    @if(auth()->user()->hasAnyRole(['admin', 'katim']))
                    <a href="{{ route('input-satu-pintu.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('input-satu-pintu.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="route" class="w-4 h-4 {{ request()->routeIs('input-satu-pintu.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Input 1 Pintu</span>
                    </a>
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

                    <a href="{{ route('rekap-kegiatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('rekap-kegiatan.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="bar-chart-3" class="w-4 h-4 {{ request()->routeIs('rekap-kegiatan.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Rekap Kegiatan</span>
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
                    <a href="{{ route('administrasi.pok.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('administrasi.pok.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="wallet-cards" class="w-4 h-4 {{ request()->routeIs('administrasi.pok.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>POK</span>
                    </a>
                </div>
            </div>
            @endif

            @if(auth()->user()->hasAnyRole(['admin', 'katim', 'keuangan', 'pimpinan']))
            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">SAKIP</p>
                <div class="space-y-1">
                    <a href="{{ route('sakip.monitoring') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('sakip.monitoring') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="bar-chart-3" class="w-4 h-4 {{ request()->routeIs('sakip.monitoring') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Monitoring</span>
                    </a>
                    <a href="{{ route('sakip.input-progres') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('sakip.input-progres') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="clipboard-edit" class="w-4 h-4 {{ request()->routeIs('sakip.input-progres') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Input Progres</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Integrasi</p>
                <div class="space-y-1">
                    <a href="{{ route('integrasi.kintra.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('integrasi.kintra.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="link-2" class="w-4 h-4 {{ request()->routeIs('integrasi.kintra.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>KINTRA</span>
                    </a>
                </div>
            </div>
            @endif

            @if(auth()->user()->hasAnyRole(['admin', 'katim', 'organik']))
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
                        <span>Satuan Pekerjaan</span>
                    </a>

                    <a href="{{ route('master.matriks-jarak.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 text-xs font-semibold rounded-xl transition-all {{ request()->routeIs('master.matriks-jarak.*') ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="route" class="w-4 h-4 {{ request()->routeIs('master.matriks-jarak.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Matriks Jarak &amp; Waktu</span>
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
                <button @click="sidebarOpen = !sidebarOpen" aria-label="Toggle Menu" class="lg:hidden relative w-11 h-11 -ml-2 flex items-center justify-center text-slate-500 hover:text-slate-800 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer">
                    <span class="absolute inset-0 flex items-center justify-center optima-icon-blur-enter" :class="sidebarOpen ? 'optima-icon-blur-hidden' : 'optima-icon-blur-visible'">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </span>
                    <span class="absolute inset-0 flex items-center justify-center optima-icon-blur-enter" :class="sidebarOpen ? 'optima-icon-blur-visible' : 'optima-icon-blur-hidden'">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </span>
                </button>
                <div class="flex items-center gap-2.5 text-xs text-slate-500">
                    <span class="hidden sm:inline hover:text-slate-700 font-medium">OPTIMA 3307</span>
                    <span class="hidden sm:inline text-slate-300">/</span>
                    <span class="text-slate-800 font-bold">@yield('title', 'Dashboard')</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @if(!auth()->user()->isAdmin() && request()->routeIs('pegawai.*', 'mitra.*', 'tim.*', 'master.wilayah.*', 'master.transport.*', 'pengaturan.*', 'hari-libur.*'))
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/70">
                        <i data-lucide="eye" class="w-3.5 h-3.5 text-amber-600"></i>
                        Mode Lihat Saja
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/70">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ auth()->user()->roleLabel() }}
                </span>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 overflow-y-auto p-6 sm:p-8 lg:p-10 optima-spring-scroll">
            <div class="max-w-7xl mx-auto space-y-7">
                @if(session('success'))
                    <div class="optima-mask-reveal flex items-center justify-between px-5 py-3.5 text-xs bg-emerald-50/80 border border-emerald-200 text-emerald-800 rounded-2xl shadow-2xs">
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

            // Sinkronisasi otomatis saat Alpine x-model / JS mengubah el.value secara programatis
            const nativeValueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            if (nativeValueDesc && nativeValueDesc.set && nativeValueDesc.get) {
                let isSyncingFp = false;
                Object.defineProperty(el, 'value', {
                    configurable: true,
                    get() {
                        return nativeValueDesc.get.call(el);
                    },
                    set(val) {
                        nativeValueDesc.set.call(el, val);
                        if (isSyncingFp) return;
                        const nextStr = val == null ? '' : String(val).trim();
                        const cur = fp.selectedDates[0]
                            ? fp.formatDate(fp.selectedDates[0], isMonth ? 'Y-m' : 'Y-m-d')
                            : '';
                        if (nextStr !== cur) {
                            isSyncingFp = true;
                            try {
                                fp.setDate(nextStr || null, false);
                            } finally {
                                isSyncingFp = false;
                            }
                        }
                    }
                });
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

        // ============================================================
        // Global Pastel Dropdown Enhancer (Desain Filter Bulan Rencana Kegiatan)
        // ============================================================
        let activeOptimaDropdown = null;

        function closeActiveOptimaDropdown() {
            if (!activeOptimaDropdown) return;
            const { menu, chevron, trigger } = activeOptimaDropdown;
            menu.classList.remove('is-open');
            chevron.classList.remove('rotate-180');
            trigger.setAttribute('aria-expanded', 'false');
            setTimeout(() => {
                if (menu.parentNode) menu.parentNode.removeChild(menu);
            }, 140);
            activeOptimaDropdown = null;
        }

        function initPastelDropdown(selectEl) {
            if (!selectEl || selectEl.dataset.optimaDropdownInit === '1') return;
            if (selectEl.multiple || selectEl.dataset.nativeSelect !== undefined) return;
            // Hindari double-wrap jika sudah ada wrapper
            if (selectEl.parentElement && selectEl.parentElement.classList.contains('optima-select-wrap')) return;

            selectEl.dataset.optimaDropdownInit = '1';

            const isCompact = selectEl.closest('.dataTables_length') !== null || selectEl.classList.contains('w-auto');
            const wrap = document.createElement('div');
            wrap.className = 'optima-select-wrap relative ' + (isCompact ? 'inline-block' : 'w-full');

            selectEl.parentNode.insertBefore(wrap, selectEl);
            wrap.appendChild(selectEl);
            selectEl.classList.add('optima-select-native');

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');

            const labelSpan = document.createElement('span');
            labelSpan.className = 'truncate font-semibold text-left';

            const chevronWrap = document.createElement('span');
            chevronWrap.className = 'shrink-0 ml-1.5 text-slate-400 transition-transform duration-200';
            chevronWrap.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>';

            trigger.appendChild(labelSpan);
            trigger.appendChild(chevronWrap);
            wrap.appendChild(trigger);

            const syncTriggerUI = () => {
                const selectedOpt = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];
                const text = selectedOpt ? selectedOpt.textContent.trim() : '-';
                const val = selectEl.value;
                const isActive = val !== '' && val !== 'all' && val !== '0';

                labelSpan.textContent = text;
                trigger.disabled = !!selectEl.disabled;
                trigger.className =
                    'inline-flex items-center justify-between gap-2 px-3.5 py-2 text-xs rounded-xl shadow-2xs transition cursor-pointer border ' +
                    (isCompact ? '' : 'w-full ') +
                    (selectEl.disabled ? 'opacity-60 cursor-not-allowed bg-slate-100 text-slate-400 border-slate-200 ' :
                        (isActive
                            ? 'bg-indigo-50/80 text-indigo-800 border-indigo-200/90 hover:bg-indigo-100/70'
                            : 'bg-slate-50/80 text-slate-700 border-slate-200/80 hover:bg-slate-100/80'));
            };

            syncTriggerUI();

            // Sinkronkan bila Alpine x-model atau script mengubah selectEl.value atau daftar <option>
            const optObserver = new MutationObserver(() => syncTriggerUI());
            optObserver.observe(selectEl, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
            selectEl.addEventListener('change', syncTriggerUI);

            // Poll ringan hanya saat value berubah secara programatik oleh Alpine x-model
            let lastKnownVal = selectEl.value;
            const valSyncInterval = setInterval(() => {
                if (!document.body.contains(selectEl)) {
                    clearInterval(valSyncInterval);
                    return;
                }
                if (selectEl.value !== lastKnownVal) {
                    lastKnownVal = selectEl.value;
                    syncTriggerUI();
                }
            }, 180);

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                if (selectEl.disabled) return;

                if (activeOptimaDropdown && activeOptimaDropdown.selectEl === selectEl) {
                    closeActiveOptimaDropdown();
                    return;
                }
                closeActiveOptimaDropdown();

                const menu = document.createElement('div');
                menu.className = 'optima-select-menu';
                menu.setAttribute('role', 'listbox');

                Array.from(selectEl.options).forEach((opt) => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.disabled = !!opt.disabled;
                    const isSelected = opt.value === selectEl.value;
                    item.className =
                        'w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition text-left ' +
                        (opt.disabled
                            ? 'text-slate-300 cursor-not-allowed '
                            : (isSelected
                                ? 'bg-indigo-50 text-indigo-700 cursor-pointer'
                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 cursor-pointer'));

                    const txt = document.createElement('span');
                    txt.className = 'truncate';
                    txt.textContent = opt.textContent.trim();
                    item.appendChild(txt);

                    if (isSelected) {
                        const check = document.createElement('span');
                        check.className = 'shrink-0 text-indigo-600';
                        check.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
                        item.appendChild(check);
                    }

                    item.addEventListener('click', (ev) => {
                        ev.stopPropagation();
                        if (opt.disabled) return;
                        selectEl.value = opt.value;
                        lastKnownVal = opt.value;
                        selectEl.dispatchEvent(new Event('input', { bubbles: true }));
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                        syncTriggerUI();
                        closeActiveOptimaDropdown();
                    });

                    menu.appendChild(item);
                });

                document.body.appendChild(menu);

                const rect = trigger.getBoundingClientRect();
                const menuWidth = Math.max(rect.width, 190);
                menu.style.minWidth = menuWidth + 'px';
                menu.style.maxWidth = Math.max(menuWidth, 340) + 'px';

                const menuHeight = Math.min(menu.scrollHeight, 288);
                const spaceBelow = window.innerHeight - rect.bottom - 12;
                const topPos = spaceBelow >= menuHeight || spaceBelow >= rect.top
                    ? Math.min(rect.bottom + 6, window.innerHeight - menuHeight - 8)
                    : Math.max(8, rect.top - menuHeight - 6);
                const leftPos = Math.min(Math.max(8, rect.left), window.innerWidth - menuWidth - 8);

                menu.style.top = topPos + 'px';
                menu.style.left = leftPos + 'px';

                chevronWrap.classList.add('rotate-180');
                trigger.setAttribute('aria-expanded', 'true');
                requestAnimationFrame(() => menu.classList.add('is-open'));

                activeOptimaDropdown = { selectEl, menu, chevron: chevronWrap, trigger };
            });
        }

        function scanPastelDropdowns(root = document) {
            root.querySelectorAll('select').forEach(initPastelDropdown);
        }

        document.addEventListener('click', (e) => {
            if (activeOptimaDropdown && !activeOptimaDropdown.menu.contains(e.target) && !activeOptimaDropdown.trigger.contains(e.target)) {
                closeActiveOptimaDropdown();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeActiveOptimaDropdown();
        });
        window.addEventListener('resize', closeActiveOptimaDropdown);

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

        window.optimaPulseConfirm = function (el) {
            if (!el || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            el.classList.remove('is-pulse-confirm');
            void el.offsetWidth;
            el.classList.add('is-pulse-confirm');
        };

        function initRubberBandScroll(container) {
            if (!container) return;
            container.style.overscrollBehaviorY = 'contain';
        }

        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
            scanPastelDatepickers();
            scanPastelDropdowns();
            initScrollReveals();
            document.querySelectorAll('.optima-spring-scroll').forEach(initRubberBandScroll);
            const mainScroll = document.querySelector('main');
            if (mainScroll) {
                mainScroll.addEventListener('scroll', closeActiveOptimaDropdown, { passive: true });
            }
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('button, [data-pulse-confirm]');
                if (btn && (btn.type === 'submit' || btn.hasAttribute('data-pulse-confirm'))) {
                    window.optimaPulseConfirm(btn);
                }
            }, { passive: true });
            const domObs = new MutationObserver((mutations) => {
                for (const m of mutations) {
                    m.addedNodes.forEach(node => {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches('input[type="date"], input[type="month"]')) {
                                initPastelDatepicker(node);
                            }
                            if (node.matches && node.matches('select')) {
                                initPastelDropdown(node);
                            }
                            if (node.querySelectorAll) {
                                scanPastelDatepickers(node);
                                scanPastelDropdowns(node);
                            }
                        }
                    });
                }
            });
            domObs.observe(document.body, { childList: true, subtree: true });
        });
    </script>
    @stack('scripts')
    @if(!auth()->user()->isAdmin() && request()->routeIs('pegawai.*', 'mitra.*', 'tim.*', 'master.wilayah.*', 'master.transport.*', 'pengaturan.*', 'hari-libur.*'))
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const mainEl = document.querySelector('main');
            if (!mainEl) return;
            mainEl.querySelectorAll('form').forEach(form => {
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'GET') {
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(btn => btn.classList.add('hidden'));
                    form.addEventListener('submit', e => e.preventDefault());
                    if (form.classList.contains('inline')) {
                        form.classList.add('hidden');
                    }
                }
            });
            mainEl.querySelectorAll('button, a').forEach(el => {
                const txt = (el.textContent || '').trim().toLowerCase();
                const isWriteAction = /^(tambah|import|edit|hapus|simpan|sync|\+\s*tambah)/.test(txt)
                    || el.hasAttribute('@click') && /openadd|openimport|edit|hapus|delete|sync/i.test(el.getAttribute('@click') || '');
                if (isWriteAction) {
                    el.classList.add('hidden');
                }
            });
        });
    </script>
    @endif
</body>
</html>
