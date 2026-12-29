@php
    $isMobile = $isMobile ?? false;
    $user = auth()->user();
    $linkAttr = $isMobile ? 'data-mobile-nav-link' : '';
    $baseLink = 'group flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium transition-colors';
    $activeLink = 'bg-indigo-50 text-indigo-700 font-semibold ring-1 ring-inset ring-indigo-200/70';
    $inactiveLink = 'text-slate-700 hover:bg-slate-100 hover:text-indigo-700';
    $headingCls = 'text-[10.5px] font-bold uppercase tracking-wider text-slate-400 px-3 pt-4 pb-1.5';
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
        $canBranchesManage = $user->can('branch.manage') || $canSettingsEdit;
        $canNotices = $user->can('institute.view_settings') || $user->can('academics.manage');
        $showTeacherPortal = $user->hasAnyRole(['teacher', 'institute_owner', 'principal']);
        $showParentPortal = $user->hasRole('parent');
        $showStudentPortal = $user->hasRole('student');
    @endphp

    <div class="space-y-0.5">
        <div class="{{ $headingCls }} pt-1">{{ __('sms.sidebar.overview') }}</div>
        <a href="{{ route('home') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('home') ? $activeLink : $inactiveLink }}">
            <x-icon name="home" class="w-4 h-4 shrink-0 {{ request()->routeIs('home') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.sidebar.dashboard') }}</span>
        </a>
        @if($canNotices)
            <a href="{{ route('tenant.notices.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.notices.*') ? $activeLink : $inactiveLink }}">
                <x-icon name="megaphone" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.notices.*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                <span>{{ __('sms.sidebar.notices') }}</span>
            </a>
        @endif

        @if($canAcademics || $canStudentsView || $canStudentsCreate)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.academics_students') }}</div>
            @if($canAcademics)
                <a href="{{ route('tenant.academics.setup') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.academics.*') ? $activeLink : $inactiveLink }}">
                    <x-icon name="academic-cap" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.academics.*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.nav.academic_setup') }}</span>
                </a>
            @endif
            @if($canStudentsView)
                <a href="{{ route('tenant.students.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.students.index') ? $activeLink : $inactiveLink }}">
                    <x-icon name="users" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.students.index') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.students.title') }}</span>
                </a>
            @endif
            @if($canStudentsCreate)
                <a href="{{ route('tenant.students.create') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.students.create') ? $activeLink : $inactiveLink }}">
                    <x-icon name="user-plus" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.students.create') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.students.new_admission') }}</span>
                </a>
                <a href="{{ route('tenant.students.import') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.students.import*') ? $activeLink : $inactiveLink }}">
                    <x-icon name="upload" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.students.import*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.sidebar.bulk_import') }}</span>
                </a>
            @endif
        @endif

        @if($canAttMark || $canAttView)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.attendance_group') }}</div>
            @if($canAttMark)
                <a href="{{ route('tenant.attendance.timetable') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.timetable') ? $activeLink : $inactiveLink }}">
                    <x-icon name="calendar" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.attendance.timetable') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.timetable') }}</span>
                </a>
                <a href="{{ route('tenant.attendance.register') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.register') ? $activeLink : $inactiveLink }}">
                    <x-icon name="check-circle" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.attendance.register') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.roll_call') }}</span>
                </a>
            @endif
            @if($canAttView)
                <a href="{{ route('tenant.attendance.leaves') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.leaves') ? $activeLink : $inactiveLink }}">
                    <x-icon name="clipboard" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.attendance.leaves') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.leaves') }}</span>
                </a>
                <a href="{{ route('tenant.attendance.analytics') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.attendance.analytics') ? $activeLink : $inactiveLink }}">
                    <x-icon name="chart-bar" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.attendance.analytics') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.attendance_analytics') }}</span>
                </a>
            @endif
        @endif

        @if($canFeeCollect || $canShifts || $canFeeManage || $canLedger)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.finance_group') }}</div>
            @if($canFeeCollect)
                <a href="{{ route('tenant.finance.terminal') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.terminal') ? $activeLink : $inactiveLink }}">
                    <x-icon name="banknotes" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.finance.terminal') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.nav.finance_pos') }}</span>
                </a>
            @endif
            @if($canShifts)
                <a href="{{ route('tenant.finance.shifts') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.shifts') ? $activeLink : $inactiveLink }}">
                    <x-icon name="lock-closed" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.finance.shifts') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.shifts') }}</span>
                </a>
            @endif
            @if($canFeeManage)
                <a href="{{ route('tenant.finance.fee-structures') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.fee-structures') ? $activeLink : $inactiveLink }}">
                    <x-icon name="tag" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.finance.fee-structures') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.fee_structures') }}</span>
                </a>
                <a href="{{ route('tenant.finance.vouchers') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.vouchers') ? $activeLink : $inactiveLink }}">
                    <x-icon name="receipt" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.finance.vouchers') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.vouchers') }}</span>
                </a>
                <a href="{{ route('tenant.finance.operations') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.operations') ? $activeLink : $inactiveLink }}">
                    <x-icon name="arrows-right-left" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.finance.operations') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.nav.expenses_refunds') }}</span>
                </a>
            @endif
            @if($canLedger)
                <a href="{{ route('tenant.finance.ledger') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.finance.ledger') ? $activeLink : $inactiveLink }}">
                    <x-icon name="book-open" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.finance.ledger') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.nav.ledger') }}</span>
                </a>
            @endif
        @endif

        @if($canExamsManage || $canMarks || $canReports)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.exams_group') }}</div>
            @if($canExamsManage)
                <a href="{{ route('tenant.exams.schedules') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.schedules') ? $activeLink : $inactiveLink }}">
                    <x-icon name="calendar-days" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.exams.schedules') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.exam_schedules') }}</span>
                </a>
            @endif
            @if($canMarks)
                <a href="{{ route('tenant.exams.marks') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.marks') ? $activeLink : $inactiveLink }}">
                    <x-icon name="pencil" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.exams.marks') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.marks_entry') }}</span>
                </a>
            @endif
            @if($canReports)
                <a href="{{ route('tenant.exams.results') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.results') ? $activeLink : $inactiveLink }}">
                    <x-icon name="document-text" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.exams.results') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.results_cards') }}</span>
                </a>
            @endif
            @if($canExamsManage)
                <a href="{{ route('tenant.exams.assessments') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.exams.assessments') ? $activeLink : $inactiveLink }}">
                    <x-icon name="trophy" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.exams.assessments') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.dashboard.academy_assessments') }}</span>
                </a>
            @endif
        @endif

        <div class="{{ $headingCls }}">{{ __('sms.sidebar.admin_group') }}</div>
        @if($canBranchesManage)
            <a href="{{ route('tenant.settings.branches') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.settings.branches') ? $activeLink : $inactiveLink }}">
                <x-icon name="building-office" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.settings.branches') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                <span>{{ __('sms.nav.campuses') }}</span>
            </a>
        @endif
        @if($canSettingsEdit)
            <a href="{{ route('tenant.settings.institute') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.settings.institute') ? $activeLink : $inactiveLink }}">
                <x-icon name="cog" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.settings.institute') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                <span>{{ __('sms.nav.institute_settings') }}</span>
            </a>
            <a href="{{ route('tenant.settings.billing') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.settings.billing') ? $activeLink : $inactiveLink }}">
                <x-icon name="credit-card" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.settings.billing') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                <span>{{ __('sms.nav.my_billing') }}</span>
            </a>
            <a href="{{ route('tenant.staff.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.staff.index') ? $activeLink : $inactiveLink }}">
                <x-icon name="briefcase" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.staff.index') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                <span>{{ __('sms.nav.staff_roles') }}</span>
            </a>
            <a href="{{ route('tenant.staff.audit-logs') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('tenant.staff.audit-logs') ? $activeLink : $inactiveLink }}">
                <x-icon name="shield-check" class="w-4 h-4 shrink-0 {{ request()->routeIs('tenant.staff.audit-logs') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                <span>{{ __('sms.sidebar.audit_logs') }}</span>
            </a>
        @endif
        <a href="{{ route('account.password.edit') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('account.*') ? $activeLink : $inactiveLink }}">
            <x-icon name="key" class="w-4 h-4 shrink-0 {{ request()->routeIs('account.*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.sidebar.account_security') }}</span>
        </a>

        @if($showTeacherPortal || $showParentPortal || $showStudentPortal)
            <div class="{{ $headingCls }}">{{ __('sms.sidebar.portals_group') }}</div>
            @if($showTeacherPortal)
                <a href="{{ route('portal.teacher') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('portal.teacher') ? $activeLink : $inactiveLink }}">
                    <x-icon name="academic-cap" class="w-4 h-4 shrink-0 {{ request()->routeIs('portal.teacher') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.portals.teacher_title') }}</span>
                </a>
            @endif
            @if($showParentPortal)
                <a href="{{ route('portal.parent') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('portal.parent*') ? $activeLink : $inactiveLink }}">
                    <x-icon name="user-group" class="w-4 h-4 shrink-0 {{ request()->routeIs('portal.parent*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.portals.parent_title') }}</span>
                </a>
            @endif
            @if($showStudentPortal)
                <a href="{{ route('portal.student') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('portal.student') ? $activeLink : $inactiveLink }}">
                    <x-icon name="users" class="w-4 h-4 shrink-0 {{ request()->routeIs('portal.student') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
                    <span>{{ __('sms.nav.students') }}</span>
                </a>
            @endif
        @endif
    </div>
@elseif($user && $user->isSuperAdmin())
    <div class="space-y-0.5">
        <div class="{{ $headingCls }} pt-1">{{ __('sms.sidebar.platform_group') }}</div>
        <a href="{{ route('super-admin.dashboard') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('super-admin.dashboard') ? $activeLink : $inactiveLink }}">
            <x-icon name="building-library" class="w-4 h-4 shrink-0 {{ request()->routeIs('super-admin.dashboard') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.nav.tenants') }}</span>
        </a>
        <a href="{{ route('super-admin.plans') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('super-admin.plans') ? $activeLink : $inactiveLink }}">
            <x-icon name="cube" class="w-4 h-4 shrink-0 {{ request()->routeIs('super-admin.plans') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.nav.plans') }}</span>
        </a>
        <a href="{{ route('super-admin.billing') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('super-admin.billing') ? $activeLink : $inactiveLink }}">
            <x-icon name="credit-card" class="w-4 h-4 shrink-0 {{ request()->routeIs('super-admin.billing') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.nav.billing') }}</span>
        </a>
        <a href="{{ route('super-admin.audit-logs') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('super-admin.audit-logs') ? $activeLink : $inactiveLink }}">
            <x-icon name="shield-check" class="w-4 h-4 shrink-0 {{ request()->routeIs('super-admin.audit-logs') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.sidebar.audit_logs') }}</span>
        </a>
        <a href="{{ route('onboarding.index') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('onboarding.*') ? $activeLink : $inactiveLink }}">
            <x-icon name="plus-circle" class="w-4 h-4 shrink-0 {{ request()->routeIs('onboarding.*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.sidebar.onboard_institute') }}</span>
        </a>

        <div class="{{ $headingCls }}">{{ __('sms.sidebar.admin_group') }}</div>
        <a href="{{ route('account.password.edit') }}" {!! $linkAttr !!} class="{{ $baseLink }} {{ request()->routeIs('account.*') ? $activeLink : $inactiveLink }}">
            <x-icon name="key" class="w-4 h-4 shrink-0 {{ request()->routeIs('account.*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-indigo-600' }}" />
            <span>{{ __('sms.sidebar.account_security') }}</span>
        </a>
    </div>
@endif
