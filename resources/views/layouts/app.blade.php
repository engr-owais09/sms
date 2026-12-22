@php
    $uiTheme = session('ui_theme', 'light');
    $rawColor = isset($tenant) ? ($tenant->settings['primary_color'] ?? '#4f46e5') : '#4f46e5';
    $brandPrimary = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $rawColor) ? $rawColor : '#4f46e5';
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale ?? 'en' }}" dir="{{ $currentDirection ?? 'ltr' }}" data-theme="{{ $uiTheme }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'EduCore SaaS') }}</title>

    <!-- Google Fonts: Inter for English & Noto Nastaliq Urdu / Noto Sans Arabic for Urdu -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Nastaliq+Urdu:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Styles & Scripts -->
    <style>
        :root {
            --brand-primary: {{ $brandPrimary }};
        }
        [dir="rtl"] {
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Segoe UI', Tahoma, sans-serif;
            letter-spacing: 0;
            line-height: 2.1;
        }
        [dir="rtl"] h1,
        [dir="rtl"] h2,
        [dir="rtl"] h3 {
            line-height: 2.25 !important;
            padding-bottom: 0.25rem;
        }
        [dir="rtl"] th {
            line-height: 2.15 !important;
            white-space: nowrap;
        }
        [dir="rtl"] button,
        [dir="rtl"] a[class*="px-"] {
            line-height: 1.9;
        }
        [dir="rtl"] input::placeholder {
            font-family: 'Noto Nastaliq Urdu', 'Segoe UI', Tahoma, sans-serif;
            letter-spacing: 0;
        }
        [dir="ltr"] {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        html[data-theme="dark"],
        [data-theme="dark"] body {
            background-color: #0f172a !important;
            color: #e2e8f0 !important;
            min-height: 100%;
        }
        [data-theme="dark"] header,
        [data-theme="dark"] footer,
        [data-theme="dark"] .bg-white {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        [data-theme="dark"] .bg-slate-50,
        [data-theme="dark"] .bg-slate-100 {
            background-color: #0f172a !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        [data-theme="dark"] .text-slate-900,
        [data-theme="dark"] .text-slate-800 {
            color: #f8fafc !important;
        }
        [data-theme="dark"] .text-slate-700,
        [data-theme="dark"] .text-slate-600 {
            color: #cbd5e1 !important;
        }
        [data-theme="dark"] .text-slate-500,
        [data-theme="dark"] .text-slate-400 {
            color: #94a3b8 !important;
        }
        [data-theme="dark"] .border-slate-200,
        [data-theme="dark"] .border-slate-100,
        [data-theme="dark"] .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: #334155 !important;
        }
        [data-theme="dark"] input,
        [data-theme="dark"] select,
        [data-theme="dark"] textarea {
            background-color: #0f172a !important;
            border-color: #475569 !important;
            color: #f8fafc !important;
        }
        [data-theme="dark"] .hover\:bg-slate-50:hover,
        [data-theme="dark"] .hover\:bg-slate-50\/60:hover {
            background-color: #334155 !important;
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full text-slate-800 antialiased flex flex-col justify-between overflow-x-hidden">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:start-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-indigo-600 focus:text-white focus:rounded-lg focus:text-xs focus:font-bold">
        Skip to main content
    </a>
    <!-- Top Global Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 min-h-16 py-2 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                @auth
                    <button
                        type="button"
                        id="mobile-menu-toggle"
                        class="xl:hidden inline-flex items-center justify-center p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        aria-expanded="false"
                        aria-controls="mobile-navigation-drawer"
                        aria-label="{{ __('sms.nav.open_menu') }}"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                @endauth

                <a href="/" class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold text-base sm:text-lg shadow-sm">
                        E
                    </span>
                    <span class="font-bold text-base sm:text-xl text-slate-900 tracking-tight">EduCore</span>
                </a>
                @if(isset($tenant))
                    <span class="hidden sm:inline text-slate-300">/</span>
                    <span class="hidden sm:inline-block truncate max-w-[11rem] text-xs font-medium px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $tenant->name }} ({{ ucfirst($tenant->type) }})
                    </span>
                @endif
            </div>

            <!-- Primary Desktop Navigation -->
            @auth
                <nav aria-label="Primary Navigation" class="hidden xl:flex flex-nowrap items-center gap-2.5 2xl:gap-4 text-xs font-semibold text-slate-600 shrink-0">
                    @if(isset($tenant))
                        <a href="{{ route('tenant.academics.setup') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.academic_setup') }}</a>
                        <a href="{{ route('tenant.students.index') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.students') }}</a>
                        <a href="{{ route('tenant.finance.terminal') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.finance_pos') }}</a>
                        <a href="{{ route('tenant.finance.operations') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.expenses_refunds') }}</a>
                        <a href="{{ route('tenant.finance.ledger') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.ledger') }}</a>
                        <a href="{{ route('tenant.attendance.register') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.attendance') }}</a>
                        <a href="{{ route('tenant.exams.results') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.exams') }}</a>
                        <a href="{{ route('tenant.staff.index') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.staff_roles') }}</a>
                    @elseif(auth()->user()->isSuperAdmin())
                        <a href="{{ route('super-admin.dashboard') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.tenants') }}</a>
                        <a href="{{ route('super-admin.plans') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.plans') }}</a>
                        <a href="{{ route('super-admin.billing') }}" class="hover:text-indigo-600 whitespace-nowrap">{{ __('sms.nav.billing') }}</a>
                    @endif
                </nav>
            @endauth

            <!-- Language & Profile Controls -->
            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <a href="?theme={{ $uiTheme === 'dark' ? 'light' : 'dark' }}" class="px-1.5 sm:px-2 py-1 rounded-lg bg-slate-100 text-xs font-semibold text-slate-700 hover:bg-slate-200" aria-label="Toggle dark mode">
                    {{ $uiTheme === 'dark' ? '☀️' : '🌙' }}
                </a>
                <!-- Bilingual Switcher -->
                <div class="flex items-center bg-slate-100 rounded-lg p-0.5 sm:p-1 text-[11px] sm:text-xs font-semibold" role="group" aria-label="{{ __('sms.nav.language') }}">
                    <a href="?lang=en" class="px-1.5 sm:px-2 py-1 rounded {{ ($currentLocale ?? 'en') === 'en' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500 hover:text-slate-900' }}">
                        <span class="sm:hidden">EN</span><span class="hidden sm:inline">English</span>
                    </a>
                    <a href="?lang=ur" class="px-1.5 sm:px-2 py-1 rounded {{ ($currentLocale ?? 'en') === 'ur' ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500 hover:text-slate-900' }}">
                        اردو
                    </a>
                </div>

                @auth
                    <div class="flex items-center gap-2 sm:gap-3 text-xs text-slate-600">
                        <span class="hidden sm:inline font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-rose-50 hover:text-rose-700 font-semibold transition">
                                {{ __('sms.nav.logout') }}
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                        {{ __('sms.nav.sign_in') }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Accessible Mobile Navigation Drawer -->
    @auth
        <div
            id="mobile-navigation-drawer"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('sms.nav.mobile_menu') }}"
            class="fixed inset-0 z-50 xl:hidden hidden"
        >
            <div id="mobile-menu-backdrop" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" aria-hidden="true"></div>
            <div class="relative flex h-full w-72 max-w-[85vw] flex-col bg-white shadow-xl border-e border-slate-200 p-5 overflow-y-auto">
                <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                    <div class="min-w-0">
                        <div class="font-bold text-base text-slate-900">EduCore</div>
                        @if(isset($tenant))
                            <div class="text-xs text-indigo-700 font-medium truncate">{{ $tenant->name }}</div>
                        @endif
                    </div>
                    <button
                        type="button"
                        id="mobile-menu-close"
                        class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        aria-label="{{ __('sms.nav.close_menu') }}"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="py-3 border-b border-slate-100 text-xs text-slate-600">
                    <span class="font-semibold text-slate-900">{{ auth()->user()->name }}</span>
                </div>

                <nav aria-label="{{ __('sms.nav.mobile_menu') }}" class="flex-1 py-4 flex flex-col gap-1 text-sm font-semibold text-slate-700">
                    @if(isset($tenant))
                        <a href="{{ route('tenant.academics.setup') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.academic_setup') }}</a>
                        <a href="{{ route('tenant.students.index') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.students') }}</a>
                        <a href="{{ route('tenant.finance.terminal') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.finance_pos') }}</a>
                        <a href="{{ route('tenant.finance.operations') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.expenses_refunds') }}</a>
                        <a href="{{ route('tenant.finance.ledger') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.ledger') }}</a>
                        <a href="{{ route('tenant.attendance.register') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.attendance') }}</a>
                        <a href="{{ route('tenant.exams.results') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.exams') }}</a>
                        <a href="{{ route('tenant.staff.index') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.staff_roles') }}</a>
                    @elseif(auth()->user()->isSuperAdmin())
                        <a href="{{ route('super-admin.dashboard') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.tenants') }}</a>
                        <a href="{{ route('super-admin.plans') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.plans') }}</a>
                        <a href="{{ route('super-admin.billing') }}" data-mobile-nav-link class="px-3 py-2.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-700">{{ __('sms.nav.billing') }}</a>
                    @endif
                </nav>
            </div>
        </div>
    @endauth

    <!-- Main Content Container -->
    <main id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Global Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; {{ date('Y') }} EduCore SaaS. {{ __('sms.nav.footer_tagline') }}</p>
        </div>
    </footer>

    @auth
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const toggleBtn = document.getElementById('mobile-menu-toggle');
                const drawer = document.getElementById('mobile-navigation-drawer');
                const closeBtn = document.getElementById('mobile-menu-close');
                const backdrop = document.getElementById('mobile-menu-backdrop');

                if (!toggleBtn || !drawer) return;

                function openMenu() {
                    drawer.classList.remove('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                    if (closeBtn) closeBtn.focus();
                }

                function closeMenu(returnFocus) {
                    drawer.classList.add('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                    if (returnFocus) toggleBtn.focus();
                }

                toggleBtn.addEventListener('click', function () {
                    const isOpen = !drawer.classList.contains('hidden');
                    if (isOpen) {
                        closeMenu(false);
                    } else {
                        openMenu();
                    }
                });

                if (closeBtn) {
                    closeBtn.addEventListener('click', function () {
                        closeMenu(true);
                    });
                }

                if (backdrop) {
                    backdrop.addEventListener('click', function () {
                        closeMenu(true);
                    });
                }

                drawer.querySelectorAll('[data-mobile-nav-link]').forEach(function (link) {
                    link.addEventListener('click', function () {
                        closeMenu(false);
                    });
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !drawer.classList.contains('hidden')) {
                        closeMenu(true);
                    }
                });
            });
        </script>
    @endauth

    @livewireScripts
</body>
</html>
