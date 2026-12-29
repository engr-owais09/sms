@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @if(isset($activeSubscription) && in_array($activeSubscription->status, ['trial', 'past_due', 'pending_verification'], true))
        <div class="rounded-xl border p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $activeSubscription->status === 'past_due' ? 'bg-rose-50 border-rose-300 text-rose-900' : 'bg-amber-50 border-amber-300 text-amber-900' }}">
            <div class="flex items-start gap-2.5 text-xs sm:text-sm">
                <x-icon name="exclamation-triangle" class="w-5 h-5 shrink-0 mt-0.5" />
                <div>
                    @if($activeSubscription->status === 'trial')
                        <span class="font-bold">{{ __('sms.tenant_billing.banner_trial', ['date' => $activeSubscription->trial_ends_at?->format('Y-m-d') ?? $activeSubscription->current_period_end?->format('Y-m-d')]) }}</span>
                    @elseif($activeSubscription->status === 'pending_verification')
                        <span class="font-bold">{{ __('sms.tenant_billing.banner_pending') }}</span>
                    @else
                        <span class="font-bold">{{ __('sms.tenant_billing.banner_grace', ['date' => $activeSubscription->grace_until?->format('Y-m-d') ?? 'soon']) }}</span>
                    @endif
                </div>
            </div>
            @can('institute.edit_settings')
                <a href="{{ route('tenant.settings.billing') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-white border border-current text-xs font-bold shrink-0 hover:opacity-90">
                    {{ __('sms.tenant_billing.banner_cta') }} →
                </a>
            @endcan
        </div>
    @endif

    <!-- Workspace Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-900 to-indigo-950 text-white rounded-2xl p-6 sm:p-8 shadow-sm">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-indigo-200 backdrop-blur-sm mb-3">
                    <x-icon :name="$tenant->isSchool() ? 'building-library' : 'academic-cap'" class="w-3.5 h-3.5" />
                    {{ $tenant->isSchool() ? __('sms.dashboard.school_badge') : __('sms.dashboard.academy_badge') }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $tenant->name }}</h1>
                <p class="text-slate-300 text-sm mt-1">
                    {{ $currentBranch ? __('sms.dashboard.campus_prefix') . ": {$currentBranch->name} ({$currentBranch->city})" : __('sms.dashboard.primary_workspace') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <x-icon name="shield-check" class="w-4 h-4" />
                    {{ __('sms.dashboard.workspace_secure') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Live KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-start justify-between gap-3">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.kpi_students') }}</span>
                <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono" dir="ltr">
                    {{ number_format((int) ($metrics['activeStudents'] ?? 0)) }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">
                    {{ __('sms.dashboard.kpi_campuses_sub', ['count' => (int) ($metrics['campusCount'] ?? 1)]) }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <x-icon name="users" class="w-5 h-5" />
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-start justify-between gap-3">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.kpi_collected') }}</span>
                <div class="mt-2 text-xl sm:text-2xl font-extrabold text-emerald-700 font-mono" dir="ltr">
                    PKR {{ number_format((float) ($metrics['collectedThisMonth'] ?? 0), 0) }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ now()->format('F Y') }}</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <x-icon name="banknotes" class="w-5 h-5" />
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-start justify-between gap-3">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.kpi_pending') }}</span>
                <div class="mt-2 text-xl sm:text-2xl font-extrabold text-amber-700 font-mono" dir="ltr">
                    PKR {{ number_format((float) ($metrics['pendingReceivables'] ?? 0), 0) }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">{{ __('sms.dashboard.due_prefix') }}: {{ $tenant->settings['fee_due_day'] ?? 10 }}</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <x-icon name="receipt" class="w-5 h-5" />
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-start justify-between gap-3">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.todays_attendance') }}</span>
                @php
                    $attPresent = (int) ($metrics['todayAttendance']['present'] ?? 0);
                    $attTotal = (int) ($metrics['todayAttendanceTotal'] ?? 0);
                @endphp
                <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono" dir="ltr">
                    {{ $attTotal > 0 ? "{$attPresent}/{$attTotal}" : '—' }}
                </div>
                <span class="text-xs text-slate-500 mt-1 block">
                    {{ $attTotal > 0 ? round(($attPresent / $attTotal) * 100) . '% ' . __('sms.portals.present') : __('sms.dashboard.attendance_not_marked') }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <x-icon name="check-circle" class="w-5 h-5" />
            </div>
        </div>
    </div>

    <!-- Executive Charts Row -->
    @if(isset($metrics))
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ __('sms.dashboard.chart_finance_title') }}</h2>
                        <p class="text-xs text-slate-500">{{ __('sms.dashboard.chart_finance_sub') }}</p>
                    </div>
                </div>
                <div class="relative h-64">
                    <canvas
                        data-chart-type="bar"
                        data-chart-config='@json($metrics['monthlyFinanceChart'])'
                    ></canvas>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col">
                <div class="mb-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('sms.dashboard.chart_attendance_title') }}</h2>
                    <p class="text-xs text-slate-500">{{ now()->format('D, d M Y') }}</p>
                </div>
                @if(($metrics['todayAttendanceTotal'] ?? 0) > 0)
                    <div class="relative w-full h-64">
                        <canvas
                            data-chart-type="doughnut"
                            data-chart-config='@json($metrics['attendanceChart'])'
                        ></canvas>
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center text-center py-10 text-slate-400 space-y-2">
                        <x-icon name="check-circle" class="w-10 h-10 text-slate-300" />
                        <p class="text-xs">{{ __('sms.dashboard.attendance_not_marked') }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Quick Shortcuts -->
    <div>
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">{{ __('sms.sidebar.quick_actions') }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @can('students.create')
                <a href="{{ route('tenant.students.create') }}" class="flex items-center gap-3 p-4 rounded-xl bg-indigo-600 text-white shadow-sm hover:bg-indigo-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                        <x-icon name="user-plus" class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.students.new_admission') }}</div>
                        <div class="text-xs text-indigo-100 truncate">{{ __('sms.students.title') }}</div>
                    </div>
                </a>
            @endcan

            @can('finance.collect_fee')
                <a href="{{ route('tenant.finance.terminal') }}" class="flex items-center gap-3 p-4 rounded-xl bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                        <x-icon name="banknotes" class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.nav.finance_pos') }}</div>
                        <div class="text-xs text-emerald-100 truncate">{{ __('sms.dashboard.shifts') }}</div>
                    </div>
                </a>
            @endcan

            @can('attendance.mark')
                <a href="{{ route('tenant.attendance.register') }}" class="flex items-center gap-3 p-4 rounded-xl bg-white border border-slate-200 text-slate-800 shadow-sm hover:border-indigo-300 hover:text-indigo-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                        <x-icon name="check-circle" class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.dashboard.roll_call') }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ __('sms.dashboard.timetable') }}</div>
                    </div>
                </a>
            @endcan

            @can('reports.view')
                <a href="{{ route('tenant.exams.results') }}" class="flex items-center gap-3 p-4 rounded-xl bg-white border border-slate-200 text-slate-800 shadow-sm hover:border-indigo-300 hover:text-indigo-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                        <x-icon name="document-text" class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.dashboard.results_cards') }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ __('sms.dashboard.marks_entry') }}</div>
                    </div>
                </a>
            @endcan
        </div>
    </div>

    <!-- Workspace Info Footer Card -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <x-icon name="shield-check" class="w-5 h-5" />
            </span>
            <div>
                <h3 class="font-bold text-slate-900 text-sm">{{ __('sms.dashboard.workspace_protected') }}</h3>
                <p class="text-xs text-slate-500">{{ __('sms.dashboard.workspace_protected_desc') }}</p>
            </div>
        </div>
        <span class="text-xs font-mono px-2.5 py-1 rounded bg-slate-100 text-slate-600 border border-slate-200 shrink-0" dir="ltr">
            {{ $tenant->slug }}.{{ config('app.base_domain', 'educore.test') }}
        </span>
    </div>
</div>
@endsection
