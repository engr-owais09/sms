@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Workspace Banner -->
    <div class="bg-gradient-to-r from-slate-900 to-indigo-950 text-white rounded-2xl p-6 sm:p-8 shadow-sm">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-indigo-300 backdrop-blur-sm mb-3">
                    {{ $tenant->isSchool() ? '🏫 ' . __('sms.dashboard.school_badge') : '🎓 ' . __('sms.dashboard.academy_badge') }}
                </span>
                <h1 class="text-3xl font-extrabold tracking-tight">{{ $tenant->name }}</h1>
                <p class="text-slate-300 text-sm mt-1">
                    {{ $currentBranch ? __('sms.dashboard.campus_prefix') . ": {$currentBranch->name} ({$currentBranch->city})" : __('sms.dashboard.primary_workspace') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ __('sms.dashboard.workspace_secure') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Quick Shortcuts (All modules available in the left sidebar) -->
    <div>
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">{{ __('sms.sidebar.quick_actions') }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @can('students.create')
                <a href="{{ route('tenant.students.create') }}" class="flex items-center gap-3 p-4 rounded-xl bg-indigo-600 text-white shadow-sm hover:bg-indigo-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center text-lg shrink-0">➕</span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.students.new_admission') }}</div>
                        <div class="text-xs text-indigo-100 truncate">{{ __('sms.students.title') }}</div>
                    </div>
                </a>
            @endcan

            @can('finance.collect_fee')
                <a href="{{ route('tenant.finance.terminal') }}" class="flex items-center gap-3 p-4 rounded-xl bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center text-lg shrink-0">💰</span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.nav.finance_pos') }}</div>
                        <div class="text-xs text-emerald-100 truncate">{{ __('sms.dashboard.shifts') }}</div>
                    </div>
                </a>
            @endcan

            @can('attendance.mark')
                <a href="{{ route('tenant.attendance.register') }}" class="flex items-center gap-3 p-4 rounded-xl bg-white border border-slate-200 text-slate-800 shadow-sm hover:border-indigo-300 hover:text-indigo-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center text-lg shrink-0">✅</span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.dashboard.roll_call') }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ __('sms.dashboard.timetable') }}</div>
                    </div>
                </a>
            @endcan

            @can('reports.view')
                <a href="{{ route('tenant.exams.results') }}" class="flex items-center gap-3 p-4 rounded-xl bg-white border border-slate-200 text-slate-800 shadow-sm hover:border-indigo-300 hover:text-indigo-700 transition-colors">
                    <span class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center text-lg shrink-0">🎓</span>
                    <div class="min-w-0">
                        <div class="font-bold text-sm truncate">{{ __('sms.dashboard.results_cards') }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ __('sms.dashboard.marks_entry') }}</div>
                    </div>
                </a>
            @endcan
        </div>
    </div>

    <!-- Dynamic Metrics by Institute Model -->
    @if($tenant->isSchool())
        <!-- SCHOOL METRICS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.academic_session') }}</span>
                <div class="mt-2 text-xl font-bold text-slate-900">{{ $tenant->settings['session_name'] ?? '2026-2027' }}</div>
                <span class="text-xs text-slate-400 mt-1 block">{{ __('sms.dashboard.active_annual_cycle') }}</span>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.classes_sections') }}</span>
                <div class="mt-2 text-2xl font-bold text-indigo-600">
                    {{ __('sms.dashboard.groups_count', ['count' => count($tenant->settings['selected_templates'] ?? [1, 2, 3, 4])]) }}
                </div>
                <span class="text-xs text-emerald-600 font-semibold mt-1 block">✓ {{ __('sms.dashboard.class_structure_ready') }}</span>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.todays_attendance') }}</span>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ __('sms.dashboard.class_register') }}</div>
                <span class="text-xs text-indigo-600 font-semibold mt-1 block">{{ __('sms.dashboard.ready_morning_call') }}</span>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.fee_voucher_cycle') }}</span>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ __('sms.dashboard.due_prefix') }}: {{ $tenant->settings['fee_due_day'] ?? 10 }}</div>
                <span class="text-xs text-slate-400 mt-1 block">{{ __('sms.dashboard.three_copy_vouchers') }}</span>
            </div>
        </div>
    @else
        <!-- ACADEMY METRICS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.programs_tracks') }}</span>
                <div class="mt-2 text-2xl font-bold text-purple-600">
                    {{ __('sms.dashboard.groups_count', ['count' => count($tenant->settings['selected_templates'] ?? [1, 2, 3, 4])]) }}
                </div>
                <span class="text-xs text-emerald-600 font-semibold mt-1 block">{{ __('sms.dashboard.entry_test_coaching') }}</span>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.active_batches') }}</span>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ __('sms.dashboard.flexible_enrollment') }}</div>
                <span class="text-xs text-slate-400 mt-1 block">{{ __('sms.dashboard.multiple_batches') }}</span>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.session_attendance') }}</span>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ __('sms.dashboard.per_lecture') }}</div>
                <span class="text-xs text-indigo-600 font-semibold mt-1 block">{{ __('sms.dashboard.per_lecture_tracking') }}</span>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.dashboard.installment_model') }}</span>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ __('sms.dashboard.course_installment') }}</div>
                <span class="text-xs text-slate-400 mt-1 block">{{ __('sms.dashboard.flexible_installments') }}</span>
            </div>
        </div>
    @endif

    <!-- Starter Guidance Card -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-lg font-bold text-slate-900 mb-2">
            {{ __('sms.dashboard.workspace_active_title') }}
        </h3>
        <p class="text-sm text-slate-600 mb-4">
            {{ __('sms.dashboard.workspace_active_desc') }}
        </p>

        <div class="flex flex-wrap gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">
                🔑 {{ __('sms.dashboard.role_label') }} {{ ucwords(str_replace('_', ' ', auth()->user()?->roles?->first()?->name ?? 'User')) }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">
                🌐 {{ __('sms.dashboard.portal_url_label') }} <span dir="ltr" class="inline-block">{{ $tenant->slug }}.{{ config('app.base_domain', 'educore.test') }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">
                🏢 {{ __('sms.dashboard.campus_prefix') }}: {{ $currentBranch?->name ?? 'Main' }}
            </span>
        </div>
    </div>
</div>
@endsection
