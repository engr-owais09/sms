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

    <!-- Quick Actions -->
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('tenant.students.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>👥</span>
            <span>{{ __('sms.students.title') }}</span>
        </a>
        <a href="{{ route('tenant.students.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold text-sm shadow-sm hover:bg-indigo-700 transition-colors">
            <span>➕</span>
            <span>{{ __('sms.students.new_admission') }}</span>
        </a>
        <a href="{{ route('tenant.finance.terminal') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 text-white font-semibold text-sm shadow-sm hover:bg-emerald-700 transition-colors">
            <span>💰</span>
            <span>{{ __('sms.nav.finance_pos') }}</span>
        </a>
        <a href="{{ route('tenant.finance.shifts') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>🔒</span>
            <span>{{ __('sms.dashboard.shifts') }}</span>
        </a>
        <a href="{{ route('tenant.finance.fee-structures') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>🏷️</span>
            <span>{{ __('sms.dashboard.fee_structures') }}</span>
        </a>
        <a href="{{ route('tenant.finance.vouchers') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>🧾</span>
            <span>{{ __('sms.dashboard.vouchers') }}</span>
        </a>
        <a href="{{ route('tenant.finance.ledger') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>📊</span>
            <span>{{ __('sms.dashboard.ledger_defaulters') }}</span>
        </a>
        <a href="{{ route('tenant.attendance.timetable') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>🗓️</span>
            <span>{{ __('sms.dashboard.timetable') }}</span>
        </a>
        <a href="{{ route('tenant.attendance.register') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>✅</span>
            <span>{{ __('sms.dashboard.roll_call') }}</span>
        </a>
        <a href="{{ route('tenant.attendance.leaves') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>📝</span>
            <span>{{ __('sms.dashboard.leaves') }}</span>
        </a>
        <a href="{{ route('tenant.attendance.analytics') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>📈</span>
            <span>{{ __('sms.dashboard.attendance_analytics') }}</span>
        </a>
        <a href="{{ route('tenant.exams.schedules') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>📅</span>
            <span>{{ __('sms.dashboard.exam_schedules') }}</span>
        </a>
        <a href="{{ route('tenant.exams.marks') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>✍️</span>
            <span>{{ __('sms.dashboard.marks_entry') }}</span>
        </a>
        <a href="{{ route('tenant.exams.results') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>🎓</span>
            <span>{{ __('sms.dashboard.results_cards') }}</span>
        </a>
        <a href="{{ route('tenant.academics.setup') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>🏛️</span>
            <span>{{ __('sms.nav.academic_setup') }}</span>
        </a>
        <a href="{{ route('tenant.staff.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>👔</span>
            <span>{{ __('sms.nav.staff_roles') }}</span>
        </a>
        <a href="{{ route('tenant.finance.operations') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>💸</span>
            <span>{{ __('sms.dashboard.expenses_refunds') }}</span>
        </a>
        <a href="{{ route('tenant.exams.assessments') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm shadow-sm hover:border-indigo-300 hover:text-indigo-600 transition-colors">
            <span>🏆</span>
            <span>{{ __('sms.dashboard.academy_assessments') }}</span>
        </a>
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
            {{ $isRtl ? 'آپ کا ورک اسپیس مکمل طور پر فعال ہے' : 'Your Isolated Workspace is Active' }}
        </h3>
        <p class="text-sm text-slate-600 mb-4">
            {{ $isRtl ? 'تمام ڈیٹا PostgreSQL Row-Level Security اور ٹیننٹ اسکوپنگ کے ذریعے مکمل طور پر محفوظ ہے۔' : 'All queries within this portal are cryptographically isolated at the database level with PostgreSQL RLS and Eloquent scopes.' }}
        </p>

        <div class="flex flex-wrap gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">
                🔑 {{ $isRtl ? 'کردار: انسٹیٹیوٹ اونر' : 'Role: Institute Owner' }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">
                🌐 {{ $isRtl ? 'سب ڈومین: ' : 'Subdomain: ' }} {{ $tenant->slug }}.educore.test
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">
                🏢 {{ $isRtl ? 'مین کیمپس: ' : 'Campus: ' }} {{ $currentBranch?->name ?? 'Main' }}
            </span>
        </div>
    </div>
</div>
@endsection
