@extends('layouts.app')

@section('content')
<div class="space-y-16 sm:space-y-20 pb-8">
    <!-- Hero Section (2-Column Split with Live Dashboard Preview) -->
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-slate-900 text-white p-7 sm:p-10 lg:p-14 shadow-xl border border-indigo-900/50">
        <!-- Ambient glow orbs & subtle grid texture -->
        <div class="pointer-events-none absolute -top-24 -end-24 w-96 h-96 rounded-full bg-indigo-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -start-24 w-80 h-80 rounded-full bg-emerald-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 36px 36px;"></div>

        <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <!-- Hero Copy -->
            <div class="lg:col-span-7 space-y-6">
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-100 border border-indigo-400/30 backdrop-blur-xs leading-normal">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                    </span>
                    {{ __('sms.landing.platform.badge') }}
                </span>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.15] text-white">
                    {{ __('sms.landing.platform.hero_title') }}
                </h1>

                <p class="text-slate-300 text-sm sm:text-base lg:text-lg leading-relaxed max-w-2xl">
                    {{ __('sms.landing.platform.hero_subtitle') }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('onboarding.index') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-bold text-sm shadow-lg shadow-indigo-950/50 transition">
                        <span>{{ __('sms.landing.platform.cta_onboard') }}</span>
                        <x-icon name="arrow-right" class="w-4 h-4 rtl:rotate-180" />
                    </a>
                    <a href="#pricing" class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 font-semibold text-sm backdrop-blur-xs transition">
                        {{ __('sms.landing.platform.cta_explore_pricing') }}
                    </a>
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-4 py-3 text-xs sm:text-sm font-semibold text-indigo-200 hover:text-white underline-offset-4 hover:underline transition">
                        {{ __('sms.landing.platform.cta_signin') }}
                    </a>
                </div>

                <div class="text-xs text-emerald-300/90 font-medium flex items-center gap-1.5">
                    <x-icon name="check-circle" class="w-4 h-4 shrink-0 text-emerald-400" />
                    <span>{{ __('sms.landing.platform.hero_no_card') }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2 text-[11px] sm:text-xs text-slate-200">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">
                        <x-icon name="shield-check" class="w-3.5 h-3.5 text-emerald-400" />
                        {{ __('sms.landing.platform.trust_rls') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">
                        <x-icon name="globe-alt" class="w-3.5 h-3.5 text-indigo-300" />
                        {{ __('sms.landing.platform.trust_rtl') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">
                        <x-icon name="printer" class="w-3.5 h-3.5 text-amber-300" />
                        {{ __('sms.landing.platform.trust_vouchers') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">
                        <x-icon name="bolt" class="w-3.5 h-3.5 text-sky-300" />
                        {{ __('sms.landing.platform.trust_hybrid') }}
                    </span>
                </div>
            </div>

            <!-- Live Dashboard Preview Mockup (Dark Glass Browser Frame) -->
            <div class="lg:col-span-5" dir="ltr">
                <div class="rounded-2xl bg-slate-900/80 border border-white/15 shadow-2xl shadow-black/50 backdrop-blur-md overflow-hidden">
                    <!-- Browser Chrome -->
                    <div class="flex items-center justify-between px-4 py-2.5 bg-slate-950/70 border-b border-white/10">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-400/80"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-400/80"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400/80"></span>
                        </div>
                        <div class="px-3 py-0.5 rounded-md bg-white/5 border border-white/10 text-[10px] font-mono text-slate-300 truncate max-w-[180px]">
                            campus.educore.pk
                        </div>
                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            Live
                        </span>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-white">{{ __('sms.landing.platform.preview_live_badge') }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-500/25 border border-indigo-400/30 text-[10px] font-semibold text-indigo-200">Hybrid Mode</span>
                        </div>

                        <!-- 3 Mini KPI Tiles -->
                        <div class="grid grid-cols-3 gap-2">
                            <div class="rounded-xl bg-white/5 border border-white/10 p-2.5 sm:p-3 min-w-0">
                                <div class="text-[9px] sm:text-[10px] text-slate-400 leading-tight truncate">{{ __('sms.landing.platform.preview_fee_recovery') }}</div>
                                <div class="mt-1 text-sm sm:text-base font-extrabold text-emerald-300 font-mono">1.48M</div>
                                <div class="text-[9px] font-mono text-emerald-400/80">PKR • +18%</div>
                            </div>
                            <div class="rounded-xl bg-white/5 border border-white/10 p-2.5 sm:p-3 min-w-0">
                                <div class="text-[9px] sm:text-[10px] text-slate-400 leading-tight truncate">{{ __('sms.landing.platform.preview_attendance') }}</div>
                                <div class="mt-1 text-sm sm:text-base font-extrabold text-sky-300 font-mono">96.8%</div>
                                <div class="text-[9px] font-mono text-sky-300/80">Today</div>
                            </div>
                            <div class="rounded-xl bg-white/5 border border-white/10 p-2.5 sm:p-3 min-w-0">
                                <div class="text-[9px] sm:text-[10px] text-slate-400 leading-tight truncate">{{ __('sms.landing.platform.preview_active_students') }}</div>
                                <div class="mt-1 text-sm sm:text-base font-extrabold text-white font-mono">842</div>
                                <div class="text-[9px] font-mono text-indigo-300/90">2 Campuses</div>
                            </div>
                        </div>

                        <!-- Mini Trend Bars -->
                        <div class="rounded-xl bg-white/[0.04] border border-white/10 p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="font-semibold text-slate-300">{{ __('sms.landing.platform.preview_trend_label') }}</span>
                                <span class="font-mono font-bold text-emerald-300">+18.4%</span>
                            </div>
                            <div class="grid grid-cols-6 gap-2 items-end h-20 pt-2">
                                <div class="flex flex-col items-center gap-1 h-full justify-end">
                                    <div class="w-full rounded-t bg-indigo-400/40" style="height: 46%"></div>
                                    <span class="text-[9px] font-mono text-slate-500">Jul</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 h-full justify-end">
                                    <div class="w-full rounded-t bg-indigo-400/55" style="height: 58%"></div>
                                    <span class="text-[9px] font-mono text-slate-500">Aug</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 h-full justify-end">
                                    <div class="w-full rounded-t bg-indigo-400/65" style="height: 64%"></div>
                                    <span class="text-[9px] font-mono text-slate-500">Sep</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 h-full justify-end">
                                    <div class="w-full rounded-t bg-indigo-400/75" style="height: 76%"></div>
                                    <span class="text-[9px] font-mono text-slate-500">Oct</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 h-full justify-end">
                                    <div class="w-full rounded-t bg-indigo-400/90" style="height: 85%"></div>
                                    <span class="text-[9px] font-mono text-slate-500">Nov</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 h-full justify-end">
                                    <div class="w-full rounded-t bg-gradient-to-t from-indigo-500 to-emerald-400" style="height: 98%"></div>
                                    <span class="text-[9px] font-mono text-emerald-300 font-bold">Dec</span>
                                </div>
                            </div>
                        </div>

                        <!-- Operational Activity Feed -->
                        <div class="space-y-2 text-[11px]" dir="{{ $currentDirection ?? 'ltr' }}">
                            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-white/[0.04] border border-white/10 text-slate-200">
                                <x-icon name="printer" class="w-3.5 h-3.5 text-amber-300 shrink-0" />
                                <span class="leading-snug">{{ __('sms.landing.platform.preview_activity_1') }}</span>
                            </div>
                            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-white/[0.04] border border-white/10 text-slate-200">
                                <x-icon name="banknotes" class="w-3.5 h-3.5 text-emerald-300 shrink-0" />
                                <span class="leading-snug">{{ __('sms.landing.platform.preview_activity_2') }}</span>
                            </div>
                            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-white/[0.04] border border-white/10 text-slate-200">
                                <x-icon name="shield-check" class="w-3.5 h-3.5 text-indigo-300 shrink-0" />
                                <span class="leading-snug">{{ __('sms.landing.platform.preview_activity_3') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Impact Metrics Strip -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-center space-y-1">
            <div class="text-2xl sm:text-3xl font-extrabold text-indigo-600 font-mono" dir="ltr">{{ __('sms.landing.platform.stat_1_val') }}</div>
            <div class="text-xs font-medium text-slate-600">{{ __('sms.landing.platform.stat_1_label') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-center space-y-1">
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-600 font-mono" dir="ltr">{{ __('sms.landing.platform.stat_2_val') }}</div>
            <div class="text-xs font-medium text-slate-600">{{ __('sms.landing.platform.stat_2_label') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-center space-y-1">
            <div class="text-2xl sm:text-3xl font-extrabold text-amber-600 font-mono" dir="ltr">{{ __('sms.landing.platform.stat_3_val') }}</div>
            <div class="text-xs font-medium text-slate-600">{{ __('sms.landing.platform.stat_3_label') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-center space-y-1">
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('sms.landing.platform.stat_4_val') }}</div>
            <div class="text-xs font-medium text-slate-600">{{ __('sms.landing.platform.stat_4_label') }}</div>
        </div>
    </section>

    <!-- Core Capabilities -->
    <section id="features" class="space-y-8 scroll-mt-24">
        <div class="text-center max-w-2xl mx-auto space-y-2.5">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                {{ __('sms.landing.platform.eyebrow_modules') }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                {{ __('sms.landing.platform.features_heading') }}
            </h2>
            <p class="text-sm sm:text-base text-slate-500">
                {{ __('sms.landing.platform.features_subtitle') }}
            </p>
        </div>

        @php
            $featureCards = [
                ['icon' => 'users', 'bg' => 'bg-indigo-50 text-indigo-600 border-indigo-100', 'tag' => 'feat_students_tag', 'title' => 'feat_students_title', 'desc' => 'feat_students_desc'],
                ['icon' => 'banknotes', 'bg' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'tag' => 'feat_finance_tag', 'title' => 'feat_finance_title', 'desc' => 'feat_finance_desc'],
                ['icon' => 'calendar-days', 'bg' => 'bg-amber-50 text-amber-600 border-amber-100', 'tag' => 'feat_attendance_tag', 'title' => 'feat_attendance_title', 'desc' => 'feat_attendance_desc'],
                ['icon' => 'academic-cap', 'bg' => 'bg-purple-50 text-purple-600 border-purple-100', 'tag' => 'feat_exams_tag', 'title' => 'feat_exams_title', 'desc' => 'feat_exams_desc'],
                ['icon' => 'briefcase', 'bg' => 'bg-sky-50 text-sky-600 border-sky-100', 'tag' => 'feat_staff_tag', 'title' => 'feat_staff_title', 'desc' => 'feat_staff_desc'],
                ['icon' => 'shield-check', 'bg' => 'bg-rose-50 text-rose-600 border-rose-100', 'tag' => 'feat_security_tag', 'title' => 'feat_security_title', 'desc' => 'feat_security_desc'],
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($featureCards as $fc)
                <div class="group bg-white rounded-2xl border border-slate-200 hover:border-indigo-300 p-6 shadow-sm hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="w-11 h-11 rounded-xl border flex items-center justify-center {{ $fc['bg'] }}">
                            <x-icon :name="$fc['icon']" class="w-5 h-5" />
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                            {{ __('sms.landing.platform.' . $fc['tag']) }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.' . $fc['title']) }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.' . $fc['desc']) }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Interactive Role Workflows Showcase -->
    <section id="workflows" class="space-y-8 scroll-mt-24">
        <div class="text-center max-w-2xl mx-auto space-y-2.5">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                {{ __('sms.landing.platform.eyebrow_workflows') }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                {{ __('sms.landing.platform.workflows_heading') }}
            </h2>
            <p class="text-sm sm:text-base text-slate-500">
                {{ __('sms.landing.platform.workflows_subtitle') }}
            </p>
        </div>

        @php
            $roleTabs = [
                'owner' => ['icon' => 'chart-bar', 'accent' => 'from-indigo-600 to-slate-900', 'pill' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                'finance' => ['icon' => 'banknotes', 'accent' => 'from-emerald-600 to-teal-900', 'pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                'teacher' => ['icon' => 'book-open', 'accent' => 'from-amber-600 to-slate-900', 'pill' => 'bg-amber-50 text-amber-800 border-amber-200'],
                'parent' => ['icon' => 'user-group', 'accent' => 'from-purple-600 to-indigo-900', 'pill' => 'bg-purple-50 text-purple-700 border-purple-200'],
            ];
        @endphp

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-center gap-2" role="tablist" aria-label="{{ __('sms.landing.platform.workflows_heading') }}">
                @foreach($roleTabs as $key => $meta)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        data-role-tab="{{ $key }}"
                        class="role-tab-btn inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold border transition {{ $loop->first ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300' }}"
                    >
                        <x-icon :name="$meta['icon']" class="w-4 h-4" />
                        <span>{{ __('sms.landing.platform.role_' . $key . '_tab') }}</span>
                    </button>
                @endforeach
            </div>

            @foreach($roleTabs as $key => $meta)
                <div
                    role="tabpanel"
                    data-role-panel="{{ $key }}"
                    class="role-tab-panel {{ $loop->first ? '' : 'hidden' }} bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden"
                >
                    <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                        <div class="lg:col-span-7 p-6 sm:p-9 space-y-5">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border {{ $meta['pill'] }}">
                                <x-icon :name="$meta['icon']" class="w-3.5 h-3.5" />
                                {{ __('sms.landing.platform.role_' . $key . '_tab') }}
                            </span>
                            <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                                {{ __('sms.landing.platform.role_' . $key . '_title') }}
                            </h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                {{ __('sms.landing.platform.role_' . $key . '_desc') }}
                            </p>
                            <ul class="space-y-3 pt-1">
                                <li class="flex items-start gap-2.5 text-sm text-slate-700">
                                    <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
                                    <span>{{ __('sms.landing.platform.role_' . $key . '_b1') }}</span>
                                </li>
                                <li class="flex items-start gap-2.5 text-sm text-slate-700">
                                    <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
                                    <span>{{ __('sms.landing.platform.role_' . $key . '_b2') }}</span>
                                </li>
                                <li class="flex items-start gap-2.5 text-sm text-slate-700">
                                    <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
                                    <span>{{ __('sms.landing.platform.role_' . $key . '_b3') }}</span>
                                </li>
                            </ul>
                        </div>
                        <div class="lg:col-span-5 bg-gradient-to-br {{ $meta['accent'] }} text-white p-7 sm:p-9 flex flex-col justify-between gap-7">
                            <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center">
                                <x-icon :name="$meta['icon']" class="w-6 h-6 text-white" />
                            </div>
                            <div class="space-y-3 rtl:space-y-5">
                                <div class="text-xs font-semibold uppercase tracking-wider text-white/80 leading-relaxed">
                                    {{ __('sms.landing.platform.role_' . $key . '_metric_label') }}
                                </div>
                                <div class="text-2xl sm:text-3xl font-extrabold text-white leading-relaxed">
                                    {{ __('sms.landing.platform.role_' . $key . '_metric_value') }}
                                </div>
                            </div>
                            <a href="{{ route('onboarding.index') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-xs font-bold text-white transition w-fit">
                                <span>{{ __('sms.landing.platform.cta_onboard') }}</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5 rtl:rotate-180" />
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Institute Models -->
    <section class="space-y-8">
        <div class="text-center max-w-2xl mx-auto space-y-2.5">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                {{ __('sms.landing.platform.eyebrow_models') }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                {{ __('sms.landing.platform.models_heading') }}
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-indigo-600 p-6 shadow-sm space-y-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700">
                    <x-icon name="building-library" class="w-3.5 h-3.5" /> School
                </span>
                <h3 class="text-lg font-bold text-slate-900">{{ __('sms.landing.platform.model_school_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.model_school_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-purple-600 p-6 shadow-sm space-y-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700">
                    <x-icon name="academic-cap" class="w-3.5 h-3.5" /> Academy
                </span>
                <h3 class="text-lg font-bold text-slate-900">{{ __('sms.landing.platform.model_academy_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.model_academy_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border-2 border-emerald-200 border-t-4 border-t-emerald-600 p-6 shadow-sm space-y-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">
                    <x-icon name="cube" class="w-3.5 h-3.5" /> Hybrid
                </span>
                <h3 class="text-lg font-bold text-slate-900">{{ __('sms.landing.platform.model_hybrid_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.model_hybrid_desc') }}</p>
            </div>
        </div>
    </section>

    <!-- 3-Step Onboarding Journey -->
    <section class="bg-white rounded-3xl border border-slate-200 p-7 sm:p-10 shadow-sm space-y-8">
        <div class="text-center max-w-2xl mx-auto space-y-2.5">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200">
                <x-icon name="clock" class="w-3.5 h-3.5" />
                {{ __('sms.landing.platform.eyebrow_steps') }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                {{ __('sms.landing.platform.steps_heading') }}
            </h2>
            <p class="text-sm sm:text-base text-slate-500">
                {{ __('sms.landing.platform.steps_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 w-full">
            @foreach([1, 2, 3] as $stepNum)
                <div class="relative rounded-2xl bg-slate-50 border border-slate-200 p-6 space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white font-mono font-extrabold text-sm flex items-center justify-center shadow-sm" dir="ltr">
                        0{{ $stepNum }}
                    </div>
                    <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.step_' . $stepNum . '_title') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.step_' . $stepNum . '_desc') }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Pricing Plans -->
    @if(isset($plans) && $plans->count() > 0)
        @php
            $estimatorPlans = $plans->where('pricing_model', 'base_plus_student')->values();
        @endphp
        <section id="pricing" class="space-y-8 scroll-mt-24">
            <div class="text-center max-w-2xl mx-auto space-y-2.5">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ __('sms.landing.platform.eyebrow_pricing') }}
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ __('sms.landing.platform.pricing_heading') }}
                </h2>
                <p class="text-sm sm:text-base text-slate-500">
                    {{ __('sms.landing.platform.pricing_subtitle') }}
                </p>
            </div>

            <!-- Billing Term Filter Bar -->
            <div class="flex flex-wrap items-center justify-center gap-2" role="tablist" aria-label="Billing term filter">
                <button type="button" data-plan-filter="all" class="plan-filter-btn px-4 py-2 rounded-full text-xs font-bold bg-indigo-600 text-white border border-indigo-600 shadow-sm transition">
                    {{ __('sms.landing.platform.tab_all') }}
                </button>
                <button type="button" data-plan-filter="monthly" class="plan-filter-btn px-4 py-2 rounded-full text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 transition">
                    {{ __('sms.landing.platform.tab_monthly') }}
                </button>
                <button type="button" data-plan-filter="yearly" class="plan-filter-btn px-4 py-2 rounded-full text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 transition">
                    {{ __('sms.landing.platform.tab_yearly') }}
                </button>
                <button type="button" data-plan-filter="biennial" class="plan-filter-btn px-4 py-2 rounded-full text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 transition">
                    {{ __('sms.landing.platform.tab_biennial') }}
                </button>
                <button type="button" data-plan-filter="triennial" class="plan-filter-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100 transition">
                    <x-icon name="sparkles" class="w-3.5 h-3.5 shrink-0" />
                    <span>{{ __('sms.landing.platform.tab_triennial') }}</span>
                </button>
            </div>

            <!-- Live Per-Student Rent Estimator -->
            @if($estimatorPlans->count() > 0)
                <div class="bg-white rounded-3xl border border-indigo-200 p-6 sm:p-7 shadow-sm space-y-5 ring-1 ring-indigo-100/80">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-slate-900">{{ __('sms.landing.platform.estimator_title') }}</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ __('sms.landing.platform.estimator_subtitle') }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <div class="flex items-center gap-2 bg-indigo-50 border border-indigo-100 rounded-xl px-3.5 py-2">
                                <span class="text-xs font-semibold text-indigo-800">{{ __('sms.landing.platform.active_students') }}:</span>
                                <span id="student-count-value" dir="ltr" class="text-base font-extrabold text-indigo-700 font-mono">150</span>
                            </div>
                            <label for="campus-count-select" class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700">
                                <span>{{ __('sms.landing.platform.active_campuses') }}:</span>
                                <select id="campus-count-select" dir="ltr" class="bg-transparent font-mono font-bold text-slate-900 focus:outline-none">
                                    @for($c = 1; $c <= 10; $c++)
                                        <option value="{{ $c }}">{{ $c }}</option>
                                    @endfor
                                </select>
                            </label>
                        </div>
                    </div>

                    <div dir="ltr">
                        <input
                            type="range"
                            id="student-count-slider"
                            min="25"
                            max="1500"
                            step="25"
                            value="150"
                            class="w-full accent-indigo-600 cursor-pointer"
                            aria-label="{{ __('sms.landing.platform.active_students') }}"
                        >
                        <div class="relative h-4 text-[11px] font-mono text-slate-400 mt-1 select-none">
                            <span class="absolute left-0">25</span>
                            <span class="absolute -translate-x-1/2" style="left: 11.86%;">200</span>
                            <span class="absolute -translate-x-1/2" style="left: 32.2%;">500</span>
                            <span class="absolute -translate-x-1/2" style="left: 66.1%;">1,000</span>
                            <span class="absolute right-0">1,500</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-[11px] bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5">
                        <span class="font-bold text-slate-700">{{ __('sms.landing.platform.slabs_strip_label') }}:</span>
                        <span dir="ltr" class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-slate-700">{{ __('sms.landing.platform.slab_1') }}</span>
                        <span dir="ltr" class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-slate-700">{{ __('sms.landing.platform.slab_2') }}</span>
                        <span dir="ltr" class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-slate-700">{{ __('sms.landing.platform.slab_3') }}</span>
                        <span dir="ltr" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono font-bold text-emerald-800">{{ __('sms.landing.platform.slab_4') }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach($estimatorPlans as $ep)
                            @php
                                $effBase = $ep->effectiveMonthlyBasePkr();
                                $rate = (float) $ep->startingStudentRatePkr();
                                $slabs = $ep->resolvedStudentSlabs();
                                $includedCampuses = (int) $ep->included_campuses;
                                $extraCampusRate = (float) $ep->extra_campus_rate_pkr;
                                $initialCalc = app(\App\Modules\SuperAdmin\Services\UsageMeteringService::class)->calculateProgressiveStudentRent(150, $slabs, $rate);
                            @endphp
                            <div
                                class="estimator-card rounded-xl border p-4 space-y-1.5 {{ $ep->promo_price_pkr !== null ? 'border-amber-300 bg-amber-50/40' : ($ep->is_featured ? 'border-indigo-300 bg-indigo-50/40' : 'border-slate-200 bg-slate-50') }}"
                                data-monthly-base="{{ $effBase }}"
                                data-student-rate="{{ $rate }}"
                                data-slabs='@json($slabs)'
                                data-included-campuses="{{ $includedCampuses }}"
                                data-extra-campus-rate="{{ $extraCampusRate }}"
                                data-duration-months="{{ $ep->durationMonths() }}"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-800 truncate"><bdi dir="ltr">{{ $ep->name }}</bdi></span>
                                    @if((float) $ep->discount_percentage > 0)
                                        <span dir="ltr" class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 shrink-0">-{{ rtrim(rtrim(number_format((float) $ep->discount_percentage, 1), '0'), '.') }}%</span>
                                    @endif
                                </div>
                                <div class="text-xl font-extrabold text-slate-900 font-mono" dir="ltr">
                                    PKR <span class="est-total">{{ number_format($effBase + $initialCalc['total_pkr']) }}</span>
                                    <span class="text-[10px] font-normal text-slate-500">/mo</span>
                                </div>
                                <div class="text-[11px] text-slate-600 flex justify-between gap-2">
                                    <span>{{ __('sms.landing.platform.fixed_base') }}:</span>
                                    <span dir="ltr" class="font-mono font-semibold">PKR {{ number_format($effBase) }}</span>
                                </div>
                                <div class="text-[11px] text-slate-600 flex justify-between gap-2">
                                    <span>{{ __('sms.landing.platform.student_rent') }}:</span>
                                    <span dir="ltr" class="font-mono font-semibold">PKR <span class="est-rent">{{ number_format($initialCalc['total_pkr']) }}</span></span>
                                </div>
                                <div class="text-[11px] text-slate-600 flex justify-between gap-2">
                                    <span>{{ __('sms.landing.platform.campus_addon') }}:</span>
                                    <span dir="ltr" class="font-mono font-semibold">PKR <span class="est-campus">0</span></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 {{ $plans->count() === 4 ? 'xl:grid-cols-4' : 'lg:grid-cols-3' }} gap-5 pt-2">
                @foreach($plans as $plan)
                    @php
                        $months = $plan->durationMonths();
                        $cycleSuffix = match ($plan->billing_cycle) {
                            'triennial' => __('sms.landing.platform.per_3years'),
                            'biennial' => __('sms.landing.platform.per_2years'),
                            'yearly' => __('sms.landing.platform.per_year'),
                            default => __('sms.landing.platform.per_month'),
                        };
                        $perks = is_array($plan->included_perks_json) ? $plan->included_perks_json : [];
                    @endphp
                    <div
                        data-billing-cycle="{{ $plan->billing_cycle }}"
                        class="plan-card relative bg-white rounded-2xl border p-6 shadow-sm hover:shadow-md transition-all flex flex-col justify-between gap-6 {{ $plan->promo_price_pkr !== null ? 'border-amber-400 ring-2 ring-amber-200/70' : ($plan->is_featured ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200') }}"
                    >
                        @if($plan->promo_price_pkr !== null)
                            <div class="absolute -top-3 start-5 px-2.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-bold uppercase tracking-wider shadow-sm">
                                {{ __('sms.landing.platform.badge_best_value') }}
                            </div>
                        @elseif($plan->is_featured)
                            <div class="absolute -top-3 start-5 px-2.5 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-bold uppercase tracking-wider shadow-sm">
                                {{ __('sms.landing.platform.badge_most_popular') }}
                            </div>
                        @endif

                        <div class="space-y-3 pt-1">
                            @if($plan->promo_badge)
                                <div class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $plan->promo_price_pkr !== null ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                    <bdi dir="ltr">{{ $plan->promo_badge }}</bdi>
                                </div>
                            @endif

                            <div class="text-[13px] font-bold text-indigo-600 uppercase tracking-wide leading-snug"><bdi dir="ltr">{{ $plan->name }}</bdi></div>

                            @if($plan->promo_price_pkr !== null)
                                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 space-y-1">
                                    <div class="text-xs font-bold text-amber-800">
                                        {{ __('sms.landing.platform.first_month_promo', ['price' => number_format((float) $plan->promo_price_pkr)]) }}
                                    </div>
                                    <div class="flex items-baseline gap-1.5" dir="ltr">
                                        <span class="text-3xl font-extrabold text-slate-900 font-mono">PKR {{ number_format($plan->effectiveMonthlyBasePkr()) }}</span>
                                        <span class="text-xs text-slate-500">/ mo</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600">
                                        {{ __('sms.landing.platform.billed_every', ['total' => number_format((float) $plan->price_pkr), 'months' => $months]) }}
                                    </div>
                                </div>
                            @else
                                <div>
                                    <div class="flex items-baseline gap-1" dir="ltr">
                                        <span class="text-3xl font-extrabold text-slate-900 font-mono">PKR {{ number_format((float) $plan->price_pkr) }}</span>
                                        <bdi class="text-xs text-slate-500">{{ $cycleSuffix }}</bdi>
                                    </div>
                                    @if($months > 1)
                                        <div class="text-xs font-semibold text-emerald-700 mt-0.5">
                                            {{ __('sms.landing.platform.effective_monthly', ['amount' => number_format($plan->effectiveMonthlyBasePkr())]) }}
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if($plan->isPerStudentRent() && $plan->hasProgressiveSlabs())
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                                    @if(($currentLocale ?? 'en') === 'ur')
                                        <span>سلیبز:</span>
                                        <span dir="ltr" class="inline-flex flex-row items-center gap-1 font-mono" style="direction: ltr; unicode-bidi: isolate;">
                                            <span>PKR {{ number_format($plan->startingStudentRatePkr()) }}</span>
                                            <span aria-hidden="true">&rarr;</span>
                                            <span>{{ number_format($plan->lowestStudentRatePkr()) }}</span>
                                        </span>
                                        <span>/ طالب علم / ماہ</span>
                                    @else
                                        <span>{{ __('sms.landing.platform.progressive_range_badge', ['start' => number_format($plan->startingStudentRatePkr()), 'low' => number_format($plan->lowestStudentRatePkr())]) }}</span>
                                    @endif
                                </div>
                            @elseif($plan->isPerStudentRent() && (float) $plan->per_student_rate_pkr > 0)
                                <div class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                                    {{ __('sms.landing.platform.per_student_month', ['rate' => number_format((float) $plan->per_student_rate_pkr)]) }}
                                </div>
                            @endif

                            @if($plan->description)
                                <p class="text-xs text-slate-600 leading-relaxed" dir="ltr">{{ $plan->description }}</p>
                            @endif

                            <ul class="space-y-2.5 pt-3 pb-2 text-xs text-slate-700 border-t border-slate-100">
                                @foreach($perks as $perk)
                                    <li class="flex items-start gap-2" dir="ltr">
                                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                        <span class="text-left">{{ $perk }}</span>
                                    </li>
                                @endforeach
                                @if($plan->unlimited_campuses)
                                    <li class="flex items-start gap-2">
                                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                        <span>{{ (float) $plan->extra_campus_rate_pkr > 0
                                            ? __('sms.landing.platform.unlimited_campuses_addon', ['included' => (int) $plan->included_campuses, 'rate' => number_format((float) $plan->extra_campus_rate_pkr)])
                                            : __('sms.landing.platform.unlimited_campuses_free') }}</span>
                                    </li>
                                @else
                                    <li class="flex items-start gap-2">
                                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                        <span>{{ __('sms.landing.platform.up_to_branches', ['count' => number_format((int) $plan->max_branches)]) }}</span>
                                    </li>
                                @endif
                                @if($plan->unlimited_students)
                                    <li class="flex items-start gap-2">
                                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                        <span>{{ __('sms.landing.platform.unlimited_students') }}</span>
                                    </li>
                                @else
                                    <li class="flex items-start gap-2">
                                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                        <span>{{ __('sms.landing.platform.up_to_students', ['count' => number_format((int) $plan->max_students)]) }}</span>
                                    </li>
                                @endif
                                @if(!$plan->unlimited_students)
                                    <li class="flex items-start gap-2">
                                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                        <span>{{ __('sms.landing.platform.up_to_staff', ['count' => number_format((int) $plan->max_staff)]) }}</span>
                                    </li>
                                @endif
                            </ul>
                        </div>

                        <a href="{{ route('onboarding.index', ['plan' => $plan->code]) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-white text-xs font-bold transition {{ $plan->promo_price_pkr !== null ? 'bg-amber-600 hover:bg-amber-700' : 'bg-slate-900 hover:bg-indigo-600' }}">
                            <span>{{ __('sms.landing.platform.choose_plan') }}</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5 rtl:rotate-180" />
                        </a>
                    </div>
                @endforeach
            </div>

            <p class="text-[11px] text-center text-slate-500 max-w-3xl mx-auto">
                @if(($currentLocale ?? 'en') === 'ur')
                    اسپلٹ بلنگ: بیس فیس منتخب مدت (ماہانہ / 1، 2 یا 3 سال) کے لیے پہلے لاک ہوتی ہے۔ فعال طلبہ کا کرایہ (پروگریسو سلیبز: <span dir="ltr" class="inline-flex flex-row items-center gap-0.5 font-mono font-semibold" style="direction: ltr; unicode-bidi: isolate;"><span>PKR 40</span><span>&rarr;</span><span>30</span><span>&rarr;</span><span>25</span><span>&rarr;</span><span>20</span></span>) اور اضافی کیمپس (مین کیمپس کے علاوہ <span dir="ltr" class="inline-block font-mono font-semibold" style="direction: ltr; unicode-bidi: isolate;">PKR 1,000</span>/ماہ) ماہانہ زیادہ سے زیادہ فعال گنتی پر الگ بل ہوتے ہیں۔
                @else
                    {{ __('sms.landing.platform.promo_fine_print') }}
                @endif
            </p>
        </section>
    @endif

    <!-- FAQ Accordion -->
    <section id="faq" class="space-y-8 scroll-mt-24">
        <div class="text-center max-w-2xl mx-auto space-y-2.5">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                {{ __('sms.landing.platform.eyebrow_faq') }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                {{ __('sms.landing.platform.faq_heading') }}
            </h2>
            <p class="text-sm sm:text-base text-slate-500">
                {{ __('sms.landing.platform.faq_subtitle') }}
            </p>
        </div>

        <div class="max-w-3xl mx-auto space-y-3">
            @foreach([1, 2, 3, 4, 5] as $faqNum)
                <details class="group bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" {{ $faqNum === 1 ? 'open' : '' }}>
                    <summary class="flex items-center justify-between gap-4 px-5 py-4 cursor-pointer list-none font-bold text-sm text-slate-900 hover:bg-slate-50 transition">
                        <span>{{ __('sms.landing.platform.faq_' . $faqNum . '_q') }}</span>
                        <x-icon name="chevron-down" class="w-4 h-4 text-slate-500 shrink-0 transition-transform duration-200 group-open:rotate-180" />
                    </summary>
                    <div class="px-5 pb-4 pt-1 text-sm text-slate-600 leading-relaxed border-t border-slate-100">
                        {{ __('sms.landing.platform.faq_' . $faqNum . '_a') }}
                    </div>
                </details>
            @endforeach
        </div>
    </section>

    <!-- Bottom CTA Banner -->
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-600 via-indigo-700 to-slate-900 text-white p-8 sm:p-12 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 shadow-lg">
        <div class="pointer-events-none absolute -top-16 -end-16 w-64 h-64 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative space-y-2 max-w-xl">
            <h2 class="text-2xl sm:text-3xl font-extrabold">{{ __('sms.landing.platform.cta_banner_title') }}</h2>
            <p class="text-indigo-100 text-sm sm:text-base">{{ __('sms.landing.platform.cta_banner_desc') }}</p>
        </div>
        <div class="relative flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('onboarding.index') }}" class="cta-primary-white inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white text-indigo-700 hover:bg-indigo-50 font-bold text-sm shadow-md transition">
                <span>{{ __('sms.landing.platform.cta_onboard') }}</span>
                <x-icon name="arrow-right" class="w-4 h-4 rtl:rotate-180" />
            </a>
            <a href="{{ route('login') }}" class="px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-sm border border-white/25 transition">
                {{ __('sms.landing.platform.cta_signin') }}
            </a>
        </div>
    </section>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Role workflow tabs
        const roleButtons = document.querySelectorAll('.role-tab-btn');
        const rolePanels = document.querySelectorAll('.role-tab-panel');
        roleButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-role-tab');
                roleButtons.forEach(function (b) {
                    b.setAttribute('aria-selected', 'false');
                    b.classList.remove('bg-indigo-600', 'text-white', 'border-indigo-600', 'shadow-sm');
                    b.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
                });
                btn.setAttribute('aria-selected', 'true');
                btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
                btn.classList.add('bg-indigo-600', 'text-white', 'border-indigo-600', 'shadow-sm');

                rolePanels.forEach(function (panel) {
                    if (panel.getAttribute('data-role-panel') === target) {
                        panel.classList.remove('hidden');
                    } else {
                        panel.classList.add('hidden');
                    }
                });
            });
        });

        // Pricing term filter tabs
        const filterButtons = document.querySelectorAll('.plan-filter-btn');
        const planCards = document.querySelectorAll('.plan-card');
        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-plan-filter');
                filterButtons.forEach(function (b) {
                    b.classList.remove('bg-indigo-600', 'bg-amber-600', 'text-white', 'shadow-sm', 'border-indigo-600', 'border-amber-600', 'hover:bg-amber-100', 'bg-white', 'text-slate-700', 'border-slate-200', 'bg-amber-50', 'text-amber-900', 'border-amber-300');
                    b.removeAttribute('style');
                    if (b.getAttribute('data-plan-filter') === 'triennial') {
                        b.classList.add('bg-amber-50', 'text-amber-900', 'border-amber-300', 'hover:bg-amber-100');
                    } else {
                        b.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
                    }
                });
                btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200', 'bg-amber-50', 'text-amber-900', 'border-amber-300', 'hover:bg-amber-100');
                if (target === 'triennial') {
                    btn.classList.add('bg-amber-600', 'text-white', 'border-amber-600', 'shadow-sm');
                    btn.style.backgroundColor = '#d97706';
                    btn.style.color = '#ffffff';
                    btn.style.borderColor = '#d97706';
                } else {
                    btn.classList.add('bg-indigo-600', 'text-white', 'border-indigo-600', 'shadow-sm');
                    btn.style.backgroundColor = '#4f46e5';
                    btn.style.color = '#ffffff';
                    btn.style.borderColor = '#4f46e5';
                }

                planCards.forEach(function (card) {
                    const cycle = card.getAttribute('data-billing-cycle');
                    if (target === 'all' || cycle === target) {
                        card.classList.remove('hidden');
                    } else {
                        card.classList.add('hidden');
                    }
                });
            });
        });

        // Live Split Billing & Progressive Slabs estimator
        const slider = document.getElementById('student-count-slider');
        const campusSelect = document.getElementById('campus-count-select');
        const countDisplay = document.getElementById('student-count-value');
        const estimatorCards = document.querySelectorAll('.estimator-card');
        if (slider && countDisplay) {
            const fmt = new Intl.NumberFormat('en-US');
            function calcProgressive(students, slabs, fallbackRate) {
                if (!Array.isArray(slabs) || slabs.length === 0) {
                    return Math.round(students * fallbackRate);
                }
                let total = 0;
                for (const slab of slabs) {
                    const from = parseInt(slab.from, 10) || 1;
                    const to = slab.to === null || slab.to === undefined ? students : parseInt(slab.to, 10);
                    const rate = parseFloat(slab.rate_pkr) || 0;
                    if (students < from) continue;
                    const upper = Math.min(students, to);
                    const qty = Math.max(0, upper - from + 1);
                    total += qty * rate;
                }
                return Math.round(total);
            }
            function recalc() {
                const students = parseInt(slider.value, 10) || 0;
                const campuses = campusSelect ? (parseInt(campusSelect.value, 10) || 1) : 1;
                countDisplay.textContent = fmt.format(students);
                estimatorCards.forEach(function (card) {
                    const base = parseFloat(card.getAttribute('data-monthly-base')) || 0;
                    const fallbackRate = parseFloat(card.getAttribute('data-student-rate')) || 0;
                    const includedCampuses = parseInt(card.getAttribute('data-included-campuses'), 10) || 1;
                    const extraCampusRate = parseFloat(card.getAttribute('data-extra-campus-rate')) || 0;
                    let slabs = [];
                    try {
                        slabs = JSON.parse(card.getAttribute('data-slabs') || '[]');
                    } catch (e) {
                        slabs = [];
                    }
                    const rent = calcProgressive(students, slabs, fallbackRate);
                    const extraCampuses = Math.max(0, campuses - includedCampuses);
                    const campusFee = Math.round(extraCampuses * extraCampusRate);
                    const total = Math.round(base + rent + campusFee);
                    const rentEl = card.querySelector('.est-rent');
                    const campusEl = card.querySelector('.est-campus');
                    const totalEl = card.querySelector('.est-total');
                    if (rentEl) rentEl.textContent = fmt.format(rent);
                    if (campusEl) campusEl.textContent = fmt.format(campusFee);
                    if (totalEl) totalEl.textContent = fmt.format(total);
                });
            }
            slider.addEventListener('input', recalc);
            if (campusSelect) campusSelect.addEventListener('change', recalc);
            recalc();
        }
    });
</script>
@endsection
