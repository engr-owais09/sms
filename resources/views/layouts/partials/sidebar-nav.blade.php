@php
    $isMobile = $isMobile ?? false;
    $user = auth()->user();
    $linkAttr = $isMobile ? 'data-mobile-nav-link' : '';
    $baseLink = 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium transition-colors';
    $activeLink = 'bg-indigo-50 text-indigo-700 font-bold';
    $inactiveLink = 'text-slate-700 hover:bg-slate-100 hover:text-indigo-700';
    $headingCls = 'text-[11px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1.5';
@endphp

@if(isset($tenant))
    @php
        $canAcademics = $user->can('academics.manage');
        $canStudentsView = $user->can('students.view');
        $canStudentsCreate = $user->can('students.create');
        $canAttMark = $user->can('attendance.mark');
        $canAttView = $user->can('attendance.view');
        $canFeeCollect = $user->can('finance.collect_fee');
        $canShifts = $user->can('finance.cashier_closing');
        $canFeeManage = $user->can('finance.manage_structures');
        $canLedger = $user->can('finance.view_vouchers');
        $canExamsManage = $user->can('exams.manage');
        $canMarks = $user->can('exams.enter_marks');
        $canReports = $user->can('reports.view');
        $canSettingsEdit = $user->can('institute.edit_settings');
        $canNotices = $user->can('institute.view_settings') || $user->can('academics.manage');
        $showTeacherPortal = $user->hasAnyRole(['teacher', 'institute_owner', 'principal']);
        $showParentPortal = $user->hasRole('parent');
        $showStudentPortal = $user->hasRole('student');
    @endphp

    <div class="space-y-0.5">
        <div class="{{ $headingCls }} pt-1">{{ __('sms.sidebar.overview') }}</div>
        <a href="{{ route('home') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('home') ? $activeLink : $inactiveLink }}">
            <span>🏠</span><span>{{ __('sms.sidebar.dashboard') }}</span>
        </a>
        @if($canNotices)
            <a href="{{ route('tenant.notices.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.notices.*') ? $activeLink : $inactiveLink }}">
                <span>📢</span><span>{{ __('sms.sidebar.notices') }}</span>
            </a>
        @endif

        @if($canAcademics || $canStudentsView || $canStudentsCreate)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.academics_students') }}</div>
            @if($canAcademics)
                <a href="{{ route('tenant.academics.setup') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.academics.*') ? $activeLink : $inactiveLink }}">
                    <span>🏛️</span><span>{{ __('sms.nav.academic_setup') }}</span>
                </a>
            @endif
            @if($canStudentsView)
                <a href="{{ route('tenant.students.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.students.index') ? $activeLink : $inactiveLink }}">
                    <span>👥</span><span>{{ __('sms.students.title') }}</span>
                </a>
            @endif
            @if($canStudentsCreate)
                <a href="{{ route('tenant.students.create') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.students.create') ? $activeLink : $inactiveLink }}">
                    <span>➕</span><span>{{ __('sms.students.new_admission') }}</span>
                </a>
                <a href="{{ route('tenant.students.import') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.students.import*') ? $activeLink : $inactiveLink }}">
                    <span>📤</span><span>{{ __('sms.sidebar.bulk_import') }}</span>
                </a>
            @endif
        @endif

        @if($canAttMark || $canAttView)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.attendance_group') }}</div>
            @if($canAttMark)
                <a href="{{ route('tenant.attendance.timetable') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.timetable') ? $activeLink : $inactiveLink }}">
                    <span>🗓️</span><span>{{ __('sms.dashboard.timetable') }}</span>
                </a>
                <a href="{{ route('tenant.attendance.register') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.register') ? $activeLink : $inactiveLink }}">
                    <span>✅</span><span>{{ __('sms.dashboard.roll_call') }}</span>
                </a>
            @endif
            @if($canAttView)
                <a href="{{ route('tenant.attendance.leaves') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.leaves') ? $activeLink : $inactiveLink }}">
                    <span>📝</span><span>{{ __('sms.dashboard.leaves') }}</span>
                </a>
                <a href="{{ route('tenant.attendance.analytics') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.analytics') ? $activeLink : $inactiveLink }}">
                    <span>📈</span><span>{{ __('sms.dashboard.attendance_analytics') }}</span>
                </a>
            @endif
        @endif

        @if($canFeeCollect || $canShifts || $canFeeManage || $canLedger)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.finance_group') }}</div>
            @if($canFeeCollect)
                <a href="{{ route('tenant.finance.terminal') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.terminal') ? $activeLink : $inactiveLink }}">
                    <span>💰</span><span>{{ __('sms.nav.finance_pos') }}</span>
                </a>
            @endif
            @if($canShifts)
                <a href="{{ route('tenant.finance.shifts') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.shifts') ? $activeLink : $inactiveLink }}">
                    <span>🔒</span><span>{{ __('sms.dashboard.shifts') }}</span>
                </a>
            @endif
            @if($canFeeManage)
                <a href="{{ route('tenant.finance.fee-structures') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.fee-structures') ? $activeLink : $inactiveLink }}">
                    <span>🏷️</span><span>{{ __('sms.dashboard.fee_structures') }}</span>
                </a>
                <a href="{{ route('tenant.finance.vouchers') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.vouchers') ? $activeLink : $inactiveLink }}">
                    <span>🧾</span><span>{{ __('sms.dashboard.vouchers') }}</span>
                </a>
                <a href="{{ route('tenant.finance.operations') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.operations') ? $activeLink : $inactiveLink }}">
                    <span>💸</span><span>{{ __('sms.nav.expenses_refunds') }}</span>
                </a>
            @endif
            @if($canLedger)
                <a href="{{ route('tenant.finance.ledger') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.ledger') ? $activeLink : $inactiveLink }}">
                    <span>📊</span><span>{{ __('sms.nav.ledger') }}</span>
                </a>
            @endif
        @endif

        @if($canExamsManage || $canMarks || $canReports)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.exams_group') }}</div>
            @if($canExamsManage)
                <a href="{{ route('tenant.exams.schedules') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.schedules') ? $activeLink : $inactiveLink }}">
                    <span>📅</span><span>{{ __('sms.dashboard.exam_schedules') }}</span>
                </a>
            @endif
            @if($canMarks)
                <a href="{{ route('tenant.exams.marks') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.marks') ? $activeLink : $inactiveLink }}">
                    <span>✍️</span><span>{{ __('sms.dashboard.marks_entry') }}</span>
                </a>
            @endif
            @if($canReports)
                <a href="{{ route('tenant.exams.results') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.results') ? $activeLink : $inactiveLink }}">
                    <span>🎓</span><span>{{ __('sms.dashboard.results_cards') }}</span>
                </a>
            @endif
            @if($canExamsManage)
                <a href="{{ route('tenant.exams.assessments') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.assessments') ? $activeLink : $inactiveLink }}">
                    <span>🏆</span><span>{{ __('sms.dashboard.academy_assessments') }}</span>
                </a>
            @endif
        @endif

        <div class="{{ $headingCls }}">{{ __('sms.sidebar.admin_group') }}</div>
        @if($canSettingsEdit)
            <a href="{{ route('tenant.staff.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.staff.index') ? $activeLink : $inactiveLink }}">
                <span>👔</span><span>{{ __('sms.nav.staff_roles') }}</span>
            </a>
            <a href="{{ route('tenant.staff.audit-logs') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.staff.audit-logs') ? $activeLink : $inactiveLink }}">
                <span>🛡️</span><span>{{ __('sms.sidebar.audit_logs') }}</span>
            </a>
        @endif
        <a href="{{ route('account.password.edit') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('account.*') ? $activeLink : $inactiveLink }}">
            <span>🔐</span><span>{{ __('sms.sidebar.account_security') }}</span>
        </a>

        @if($showTeacherPortal || $showParentPortal || $showStudentPortal)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.portals_group') }}</div>
            @if($showTeacherPortal)
                <a href="{{ route('portal.teacher') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('portal.teacher') ? $activeLink : $inactiveLink }}">
                    <span>🧑‍🏫</span><span>{{ __('sms.portals.teacher_title') }}</span>
                </a>
            @endif
            @if($showParentPortal)
                <a href="{{ route('portal.parent') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('portal.parent*') ? $activeLink : $inactiveLink }}">
                    <span>👪</span><span>{{ __('sms.portals.parent_title') }}</span>
                </a>
            @endif
            @if($showStudentPortal)
                <a href="{{ route('portal.student') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('portal.student') ? $activeLink : $inactiveLink }}">
                    <span>🎒</span><span>{{ __('sms.nav.students') }}</span>
                </a>
            @endif
        @endif
    </div>
@elseif($user && $user->isSuperAdmin())
    <div class="space-y-0.5">
        <div class="{{ $headingCls }} pt-1">{{ __('sms.sidebar.platform_group') }}</div>
        <a href="{{ route('super-admin.dashboard') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('super-admin.dashboard') ? $activeLink : $inactiveLink }}">
            <span>🏫</span><span>{{ __('sms.nav.tenants') }}</span>
        </a>
        <a href="{{ route('super-admin.plans') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('super-admin.plans') ? $activeLink : $inactiveLink }}">
            <span>📦</span><span>{{ __('sms.nav.plans') }}</span>
        </a>
        <a href="{{ route('super-admin.billing') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('super-admin.billing') ? $activeLink : $inactiveLink }}">
            <span>💳</span><span>{{ __('sms.nav.billing') }}</span>
        </a>
        <a href="{{ route('onboarding.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('onboarding.*') ? $activeLink : $inactiveLink }}">
            <span>➕</span><span>{{ __('sms.sidebar.onboard_institute') }}</span>
        </a>

        <div class="{{ $headingCls }}">{{ __('sms.sidebar.admin_group') }}</div>
        <a href="{{ route('account.password.edit') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('account.*') ? $activeLink : $inactiveLink }}">
            <span>🔐</span><span>{{ __('sms.sidebar.account_security') }}</span>
        </a>
    </div>
@endif
