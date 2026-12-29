@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                {{ __('sms.super_admin.title') }}
            </h1>
            <p class="text-sm text-slate-500">
                {{ __('sms.super_admin.subtitle') }}
            </p>
        </div>

        <div class="flex flex-wrap lg:flex-nowrap items-center gap-2 shrink-0">
            <a href="{{ route('super-admin.audit-logs') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold text-xs hover:border-indigo-300 hover:text-indigo-600 shadow-sm whitespace-nowrap shrink-0">
                <x-icon name="shield-check" class="w-4 h-4 text-slate-500" />
                <span>{{ __('sms.super_admin.audit_logs_btn') }}</span>
            </a>
            <a href="{{ route('super-admin.plans') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold text-xs hover:border-indigo-300 hover:text-indigo-600 shadow-sm whitespace-nowrap shrink-0">
                <x-icon name="cube" class="w-4 h-4 text-slate-500" />
                <span>{{ __('sms.super_admin.plans_btn') }}</span>
            </a>
            <a href="{{ route('super-admin.billing') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold text-xs hover:border-indigo-300 hover:text-indigo-600 shadow-sm whitespace-nowrap shrink-0">
                <x-icon name="credit-card" class="w-4 h-4 text-slate-500" />
                <span>{{ __('sms.super_admin.billing_btn') }}</span>
            </a>
            <a href="{{ route('onboarding.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-indigo-600 text-white font-semibold text-xs hover:bg-indigo-700 shadow-sm transition-all whitespace-nowrap shrink-0">
                <x-icon name="plus-circle" class="w-4 h-4" />
                <span>{{ __('sms.super_admin.onboard_btn') }}</span>
            </a>
        </div>
    </div>

    <!-- Action Alerts -->
    @if($pendingVerificationCount > 0 || $expiringSoonCount > 0)
        @php $bothAlerts = ($pendingVerificationCount > 0 && $expiringSoonCount > 0); @endphp
        <div class="grid grid-cols-1 {{ $bothAlerts ? 'md:grid-cols-2' : '' }} gap-4">
            @if($pendingVerificationCount > 0)
                <a href="{{ route('super-admin.billing') }}#verifications" class="flex items-center justify-between gap-4 p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 hover:bg-amber-100 transition">
                    <div>
                        <div class="text-sm font-bold">{{ __('sms.super_admin.pending_verifications_alert', ['count' => $pendingVerificationCount]) }}</div>
                        <div class="text-xs opacity-80">{{ __('sms.super_admin.pending_verifications_desc') }}</div>
                    </div>
                    <span class="text-xs font-bold px-3 py-1.5 rounded-lg bg-amber-200 text-amber-900 whitespace-nowrap shrink-0">{{ __('sms.super_admin.review_now') }} →</span>
                </a>
            @endif

            @if($expiringSoonCount > 0)
                <a href="{{ route('super-admin.billing') }}" class="flex items-center justify-between gap-4 p-4 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 hover:bg-indigo-100 transition">
                    <div>
                        <div class="text-sm font-bold">{{ __('sms.super_admin.expiring_soon_alert', ['count' => $expiringSoonCount]) }}</div>
                        <div class="text-xs opacity-80">{{ __('sms.super_admin.expiring_soon_desc') }}</div>
                    </div>
                    <span class="text-xs font-bold px-3 py-1.5 rounded-lg bg-indigo-200 text-indigo-900 whitespace-nowrap shrink-0">{{ __('sms.super_admin.billing_btn') }} →</span>
                </a>
            @endif
        </div>
    @endif

    <!-- Metrics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.super_admin.total_institutes') }}</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-bold text-slate-900">{{ $totalTenants }}</span>
                <span class="text-xs font-medium text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded">{{ __('sms.super_admin.all_registered') }}</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.super_admin.active_institutes') }}</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-bold text-emerald-600">{{ $activeTenants }}</span>
                <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded font-mono" dir="ltr">
                    MRR PKR {{ number_format((float) ($estimatedMrrPkr ?? 0), 0) }}
                </span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.super_admin.trial_institutes') }}</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-bold text-amber-600">{{ $trialTenants }}</span>
                <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded">{{ __('sms.super_admin.total_campuses') }}: {{ $totalBranches }}</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('sms.super_admin.suspended') }}</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-bold text-rose-600">{{ $suspendedTenants }}</span>
                <span class="text-xs font-medium text-rose-700 bg-rose-50 px-2 py-0.5 rounded">{{ __('sms.super_admin.access_locked') }}</span>
            </div>
        </div>
    </div>

    <!-- Platform Executive Analytics -->
    @if(isset($monthlyRevenueChart, $planDistributionChart))
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="mb-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('sms.super_admin.chart_revenue_title') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('sms.super_admin.chart_revenue_sub') }}</p>
                </div>
                <div class="relative h-64">
                    <canvas
                        data-chart-type="bar"
                        data-chart-config='@json($monthlyRevenueChart)'
                    ></canvas>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col">
                <div class="mb-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('sms.super_admin.chart_plans_title') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('sms.super_admin.chart_plans_sub') }}</p>
                </div>
                @if(count($planDistributionChart['data']['labels'] ?? []) > 0)
                    <div class="relative w-full h-64">
                        <canvas
                            data-chart-type="doughnut"
                            data-chart-config='@json($planDistributionChart)'
                        ></canvas>
                    </div>
                @else
                    <div class="flex-1 flex items-center justify-center text-xs text-slate-400 py-10">
                        {{ __('sms.super_admin.no_subscriptions') }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Tenants Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <h2 class="font-bold text-slate-800 text-base">
                {{ __('sms.super_admin.registered_heading') }}
            </h2>

            <form method="GET" action="{{ route('super-admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('sms.super_admin.search_placeholder') }}"
                    class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg"
                >
                <select name="plan" class="px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white">
                    <option value="">{{ __('sms.super_admin.all_plans') }}</option>
                    @foreach($plans as $pl)
                        <option value="{{ $pl->code }}" {{ $planFilter === $pl->code ? 'selected' : '' }}>{{ $pl->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white">
                    <option value="">{{ __('sms.super_admin.all_statuses') }}</option>
                    <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="trial" {{ $statusFilter === 'trial' ? 'selected' : '' }}>Trial</option>
                    <option value="pending_verification" {{ $statusFilter === 'pending_verification' ? 'selected' : '' }}>Pending Verification</option>
                    <option value="suspended" {{ $statusFilter === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-bold hover:bg-indigo-700">
                    {{ __('sms.super_admin.filter_btn') }}
                </button>
                @if($search !== '' || $planFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('super-admin.dashboard') }}" class="px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:underline">{{ __('sms.super_admin.clear_filter') }}</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3.5 text-start">{{ __('sms.super_admin.col_institute') }}</th>
                        <th class="px-5 py-3.5 text-start">{{ __('sms.super_admin.col_domain') }}</th>
                        <th class="px-5 py-3.5 text-start">{{ __('sms.super_admin.col_plan') }}</th>
                        <th class="px-5 py-3.5 text-center">{{ __('sms.super_admin.col_usage') }}</th>
                        <th class="px-5 py-3.5 text-start">{{ __('sms.super_admin.col_status') }}</th>
                        <th class="px-5 py-3.5 text-end">{{ __('sms.super_admin.col_action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tenants as $t)
                        @php
                            $sub = $latestSubscriptions->get($t->id);
                            $stuCount = (int) ($studentCounts->get($t->id) ?? 0);
                            $typeLabel = match ($t->type) {
                                'school' => 'School',
                                'academy' => 'Academy',
                                default => 'Hybrid',
                            };
                            $typeIcon = match ($t->type) {
                                'school' => 'building-library',
                                'academy' => 'academic-cap',
                                default => 'building-office',
                            };
                            $tenantUrl = "{$scheme}://{$t->slug}.{$baseDomain}{$portSuffix}";
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900">{{ $t->name }}</div>
                                <div class="inline-flex items-center gap-1 text-xs text-slate-500 uppercase tracking-wider mt-0.5">
                                    <x-icon :name="$typeIcon" class="w-3.5 h-3.5 text-slate-400" />
                                    <span>{{ $typeLabel }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-indigo-600" dir="ltr">
                                <a href="{{ $tenantUrl }}" target="_blank" class="hover:underline">
                                    {{ $t->slug }}.{{ $baseDomain }}
                                </a>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                @if($sub && $sub->plan)
                                    <div class="font-semibold text-slate-800"><bdi dir="ltr">{{ $sub->plan->name }}</bdi></div>
                                    <div class="text-[11px] text-slate-500 font-mono" dir="ltr">
                                        Exp: {{ $sub->current_period_end?->format('Y-m-d') ?? '—' }}
                                    </div>
                                    @if($sub->isInGracePeriod())
                                        <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                            Grace → {{ $sub->grace_until->format('Y-m-d') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center text-xs whitespace-nowrap" dir="ltr">
                                <div class="font-semibold text-slate-800">{{ $t->branches->count() }} / {{ $sub?->hasUnlimitedBranches() ? '∞' : ($sub?->effectiveMaxBranches() ?? '—') }} br</div>
                                <div class="text-[11px] text-slate-500">{{ number_format($stuCount) }} / {{ $sub?->hasUnlimitedStudents() ? '∞' : ($sub ? number_format($sub->effectiveMaxStudents()) : '—') }} stu</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $t->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (in_array($t->status, ['trial', 'pending_verification']) ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200') }}">
                                    {{ ucfirst(str_replace('_', ' ', $t->status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-end whitespace-nowrap">
                                <form action="{{ route('super-admin.tenants.toggle-status', $t) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold px-3 py-1 rounded border {{ $t->status === 'active' ? 'border-rose-200 text-rose-600 hover:bg-rose-50' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50' }}">
                                        {{ $t->status === 'active' ? ($isRtl ? 'معطل کریں' : 'Suspend') : ($isRtl ? 'بحال کریں' : 'Activate') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                {{ $isRtl ? 'کوئی تعلیمی ادارہ رجسٹرڈ نہیں ہے۔' : 'No institutes found matching your filters.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tenants->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
