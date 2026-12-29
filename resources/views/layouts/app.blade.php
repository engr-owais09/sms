@php
    $uiTheme = session('ui_theme', 'light');
    $rawColor = isset($tenant) ? ($tenant->settings['brand_color'] ?? $tenant->settings['primary_color'] ?? '#4f46e5') : '#4f46e5';
    $brandPrimary = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $rawColor) ? $rawColor : '#4f46e5';
    $tenantLogoPath = isset($tenant) ? ($tenant->settings['logo_path'] ?? null) : null;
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
        html {
            scroll-behavior: smooth;
        }
        :root {
            --brand-primary: {{ $brandPrimary }};
        }
        [dir="rtl"] {
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Segoe UI', Tahoma, sans-serif;
            letter-spacing: 0;
            line-height: 2.25;
        }
        [dir="rtl"] p {
            line-height: 2.3 !important;
        }
        [dir="rtl"] h1,
        [dir="rtl"] h2,
        [dir="rtl"] h3 {
            line-height: 2.35 !important;
            padding-bottom: 0.35rem;
        }
        [dir="rtl"] th {
            line-height: 2.15 !important;
            white-space: nowrap;
        }
        [dir="rtl"] button,
        [dir="rtl"] a[class*="px-"] {
            line-height: 1.9;
        }
        [dir="rtl"] label {
            line-height: 2.05;
            margin-bottom: 0.35rem;
        }
        [dir="rtl"] .truncate {
            line-height: 1.9;
        }
        [dir="rtl"] input::placeholder {
            font-family: 'Noto Nastaliq Urdu', 'Segoe UI', Tahoma, sans-serif;
            letter-spacing: 0;
        }
        [dir="ltr"] {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        html[data-theme="dark"] {
            color-scheme: dark;
        }
        html[data-theme="dark"],
        [data-theme="dark"] body {
            background-color: #0f172a !important;
            color: #e2e8f0 !important;
            min-height: 100%;
        }
        [data-theme="dark"] header,
        [data-theme="dark"] footer,
        [data-theme="dark"] aside,
        [data-theme="dark"] .bg-white {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        [data-theme="dark"] .bg-indigo-50,
        [data-theme="dark"] .bg-indigo-50\/40 {
            background-color: rgba(99, 102, 241, 0.18) !important;
            color: #c7d2fe !important;
            border-color: rgba(99, 102, 241, 0.35) !important;
        }
        [data-theme="dark"] .bg-amber-50,
        [data-theme="dark"] .bg-amber-50\/40,
        [data-theme="dark"] .bg-amber-100 {
            background-color: rgba(217, 119, 6, 0.18) !important;
            border-color: rgba(245, 158, 11, 0.45) !important;
        }
        [data-theme="dark"] .bg-emerald-50,
        [data-theme="dark"] .bg-emerald-100 {
            background-color: rgba(16, 185, 129, 0.16) !important;
            border-color: rgba(52, 211, 153, 0.4) !important;
        }
        [data-theme="dark"] .bg-purple-50,
        [data-theme="dark"] .bg-purple-100 {
            background-color: rgba(168, 85, 247, 0.16) !important;
            border-color: rgba(192, 132, 252, 0.35) !important;
            color: #d8b4fe !important;
        }
        [data-theme="dark"] .bg-sky-50,
        [data-theme="dark"] .bg-sky-100 {
            background-color: rgba(14, 165, 233, 0.16) !important;
            border-color: rgba(56, 189, 248, 0.35) !important;
            color: #7dd3fc !important;
        }
        [data-theme="dark"] .bg-rose-50,
        [data-theme="dark"] .bg-rose-100 {
            background-color: rgba(244, 63, 94, 0.16) !important;
            border-color: rgba(251, 113, 133, 0.35) !important;
            color: #fda4af !important;
        }
        [data-theme="dark"] .text-purple-600,
        [data-theme="dark"] .text-purple-700 {
            color: #d8b4fe !important;
        }
        [data-theme="dark"] .text-sky-600,
        [data-theme="dark"] .text-sky-700 {
            color: #7dd3fc !important;
        }
        [data-theme="dark"] .text-rose-600,
        [data-theme="dark"] .text-rose-700 {
            color: #fda4af !important;
        }
        [data-theme="dark"] details summary:hover {
            background-color: #334155 !important;
        }
        [data-theme="dark"] a.cta-primary-white {
            background-color: #ffffff !important;
            color: #4338ca !important;
            border-color: #ffffff !important;
        }
        [data-theme="dark"] a.cta-primary-white:hover {
            background-color: #eef2ff !important;
        }
        [data-theme="dark"] .text-amber-800,
        [data-theme="dark"] .text-amber-900 {
            color: #fde68a !important;
        }
        [data-theme="dark"] .text-emerald-700,
        [data-theme="dark"] .text-emerald-800 {
            color: #6ee7b7 !important;
        }
        [data-theme="dark"] .text-indigo-600,
        [data-theme="dark"] .text-indigo-700,
        [data-theme="dark"] .text-indigo-800 {
            color: #c7d2fe !important;
        }
        [data-theme="dark"] .border-indigo-100,
        [data-theme="dark"] .border-indigo-200,
        [data-theme="dark"] .border-indigo-300,
        [data-theme="dark"] .border-indigo-400 {
            border-color: rgba(129, 140, 248, 0.45) !important;
        }
        [data-theme="dark"] .border-amber-200,
        [data-theme="dark"] .border-amber-300,
        [data-theme="dark"] .border-amber-400 {
            border-color: rgba(245, 158, 11, 0.45) !important;
        }
        [data-theme="dark"] .ring-indigo-100,
        [data-theme="dark"] .ring-amber-200\/70 {
            --tw-ring-color: rgba(129, 140, 248, 0.3) !important;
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
        [data-theme="dark"] .border-t-indigo-600 {
            border-top-color: #6366f1 !important;
        }
        [data-theme="dark"] .border-t-purple-600 {
            border-top-color: #a855f7 !important;
        }
        [data-theme="dark"] .border-t-emerald-600 {
            border-top-color: #10b981 !important;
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
<body class="min-h-full text-slate-800 antialiased flex flex-col justify-between overflow-x-clip">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:start-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-indigo-600 focus:text-white focus:rounded-lg focus:text-xs focus:font-bold">
        Skip to main content
    </a>
    <!-- Top Global Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40">
        <div class="w-full px-3 sm:px-6 lg:px-8 min-h-16 py-2 flex items-center justify-between gap-2">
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
                    @if($tenantLogoPath)
                        <img src="{{ asset('storage/' . $tenantLogoPath) }}" alt="{{ $tenant->name }}" class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg object-contain bg-white border border-slate-200 p-0.5 shadow-sm">
                    @else
                        <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg text-white flex items-center justify-center font-bold text-base sm:text-lg shadow-sm" style="background-color: var(--brand-primary);">
                            {{ isset($tenant) ? strtoupper(substr($tenant->name, 0, 1)) : 'E' }}
                        </span>
                    @endif
                    <span class="hidden sm:inline font-bold text-base sm:text-xl text-slate-900 tracking-tight">EduCore</span>
                </a>
                @if(isset($tenant))
                    <span class="hidden sm:inline text-slate-300">/</span>
                    <span class="hidden sm:inline-block truncate max-w-[16rem] text-xs font-medium px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $tenant->name }} ({{ ucfirst($tenant->type) }})
                    </span>
                @endif
            </div>

            @if(!auth()->check() && !isset($tenant) && request()->routeIs('home'))
                <nav aria-label="Landing sections" class="hidden lg:flex items-center gap-6 text-xs font-semibold text-slate-600">
                    <a href="#features" class="hover:text-indigo-600 transition">{{ __('sms.landing.platform.nav_features') }}</a>
                    <a href="#workflows" class="hover:text-indigo-600 transition">{{ __('sms.landing.platform.nav_workflows') }}</a>
                    <a href="#pricing" class="hover:text-indigo-600 transition">{{ __('sms.landing.platform.nav_pricing') }}</a>
                    <a href="#faq" class="hover:text-indigo-600 transition">{{ __('sms.landing.platform.nav_faq') }}</a>
                </nav>
            @endif

            <!-- Search, Language & Profile Controls -->
            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                @auth
                    <button
                        type="button"
                        id="global-search-trigger"
                        class="inline-flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200/80 border border-slate-200 text-slate-600 text-xs font-medium transition"
                        aria-label="{{ __('sms.search.placeholder') }}"
                    >
                        <x-icon name="search" class="w-3.5 h-3.5 text-slate-500" />
                        <span class="hidden md:inline">{{ __('sms.search.trigger') }}</span>
                        <kbd class="hidden md:inline-block px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono text-slate-500" dir="ltr">Ctrl K</kbd>
                    </button>
                @endauth
                <a href="?theme={{ $uiTheme === 'dark' ? 'light' : 'dark' }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition" aria-label="Toggle dark mode">
                    <x-icon :name="$uiTheme === 'dark' ? 'sun' : 'moon'" class="w-4 h-4" />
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

                <nav aria-label="{{ __('sms.nav.mobile_menu') }}" class="flex-1 py-3 overflow-y-auto">
                    @include('layouts.partials.sidebar-nav', ['isMobile' => true])
                </nav>
            </div>
        </div>
    @endauth

    <!-- App Shell (Persistent Sidebar for Authenticated Users) -->
    @auth
        <div class="flex-1 flex min-w-0">
            <aside aria-label="Primary Navigation" class="hidden xl:flex xl:flex-col w-64 shrink-0 bg-white border-e border-slate-200 overflow-y-auto">
                <div class="px-3 py-4 flex-1">
                    @include('layouts.partials.sidebar-nav', ['isMobile' => false])
                </div>
            </aside>

            <main id="main-content" class="flex-1 min-w-0 px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
                <div class="max-w-7xl mx-auto">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>
        </div>
    @else
        <!-- Main Content Container (Guest / Public Pages) -->
        <main id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    @endauth

    <!-- Global Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; {{ date('Y') }} EduCore SaaS. {{ __('sms.nav.footer_tagline') }}</p>
        </div>
    </footer>

    @auth
        <!-- Global Quick Search Modal (Ctrl+K) -->
        <div
            id="global-search-modal"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('sms.search.placeholder') }}"
            class="fixed inset-0 z-50 hidden flex items-start justify-center pt-16 sm:pt-24 px-4"
        >
            <div id="global-search-backdrop" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" aria-hidden="true"></div>
            <div class="relative w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-200">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 shrink-0" />
                    <input
                        id="global-search-input"
                        type="text"
                        placeholder="{{ __('sms.search.placeholder') }}"
                        class="flex-1 bg-transparent text-sm text-slate-900 placeholder-slate-400 focus:outline-none border-0 p-0"
                        autocomplete="off"
                    >
                    <button type="button" id="global-search-close" class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-500 hover:bg-slate-200">
                        Esc
                    </button>
                </div>
                <div id="global-search-results" class="max-h-80 overflow-y-auto divide-y divide-slate-100 p-2">
                    <p class="py-6 text-center text-xs text-slate-400">{{ __('sms.search.hint') }}</p>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const toggleBtn = document.getElementById('mobile-menu-toggle');
                const drawer = document.getElementById('mobile-navigation-drawer');
                const closeBtn = document.getElementById('mobile-menu-close');
                const backdrop = document.getElementById('mobile-menu-backdrop');

                function openMenu() {
                    if (!drawer || !toggleBtn) return;
                    drawer.classList.remove('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                    if (closeBtn) closeBtn.focus();
                }

                function closeMenu(returnFocus) {
                    if (!drawer || !toggleBtn) return;
                    drawer.classList.add('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                    if (returnFocus) toggleBtn.focus();
                }

                if (toggleBtn && drawer) {
                    toggleBtn.addEventListener('click', function () {
                        const isOpen = !drawer.classList.contains('hidden');
                        if (isOpen) {
                            closeMenu(false);
                        } else {
                            openMenu();
                        }
                    });
                    if (closeBtn) closeBtn.addEventListener('click', () => closeMenu(true));
                    if (backdrop) backdrop.addEventListener('click', () => closeMenu(true));
                    drawer.querySelectorAll('[data-mobile-nav-link]').forEach(function (link) {
                        link.addEventListener('click', () => closeMenu(false));
                    });
                }

                // Global Quick Search (Ctrl+K / Cmd+K)
                const searchTrigger = document.getElementById('global-search-trigger');
                const searchModal = document.getElementById('global-search-modal');
                const searchBackdrop = document.getElementById('global-search-backdrop');
                const searchClose = document.getElementById('global-search-close');
                const searchInput = document.getElementById('global-search-input');
                const searchResults = document.getElementById('global-search-results');
                const searchUrl = @json(route('global.quick-search'));
                let searchTimer = null;

                function escapeHtml(str) {
                    return String(str || '').replace(/[&<>"']/g, function (c) {
                        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                    });
                }

                async function runSearch(q) {
                    if (!searchResults) return;
                    try {
                        const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        const items = Array.isArray(data.results) ? data.results : [];
                        if (items.length === 0) {
                            searchResults.innerHTML = '<p class="py-6 text-center text-xs text-slate-400">' + escapeHtml(@json(__('sms.search.empty'))) + '</p>';
                            return;
                        }
                        searchResults.innerHTML = items.map(function (item) {
                            const badge = item.type === 'student' ? 'Student' : (item.type === 'invoice' ? 'Voucher' : (item.type === 'tenant' ? 'Institute' : 'Page'));
                            return '<a href="' + escapeHtml(item.url) + '" class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg hover:bg-indigo-50 transition">' +
                                '<div class="min-w-0">' +
                                    '<div class="text-sm font-semibold text-slate-900 truncate">' + escapeHtml(item.title) + '</div>' +
                                    '<div class="text-xs text-slate-500 truncate">' + escapeHtml(item.subtitle) + '</div>' +
                                '</div>' +
                                '<span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-600 shrink-0">' + badge + '</span>' +
                            '</a>';
                        }).join('');
                    } catch (e) {
                        // silent fallback
                    }
                }

                function openSearch() {
                    if (!searchModal) return;
                    searchModal.classList.remove('hidden');
                    if (searchInput) {
                        searchInput.focus();
                        runSearch(searchInput.value || '');
                    }
                }

                function closeSearch() {
                    if (!searchModal) return;
                    searchModal.classList.add('hidden');
                }

                if (searchTrigger) searchTrigger.addEventListener('click', openSearch);
                if (searchClose) searchClose.addEventListener('click', closeSearch);
                if (searchBackdrop) searchBackdrop.addEventListener('click', closeSearch);
                if (searchInput) {
                    searchInput.addEventListener('input', function () {
                        clearTimeout(searchTimer);
                        searchTimer = setTimeout(() => runSearch(searchInput.value), 180);
                    });
                }

                document.addEventListener('keydown', function (event) {
                    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                        event.preventDefault();
                        openSearch();
                    } else if (event.key === 'Escape') {
                        if (searchModal && !searchModal.classList.contains('hidden')) {
                            closeSearch();
                        } else if (drawer && !drawer.classList.contains('hidden')) {
                            closeMenu(true);
                        }
                    }
                });
            });
        </script>
    @endauth

    @livewireScripts
</body>
</html>
