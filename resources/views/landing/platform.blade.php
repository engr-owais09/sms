@extends('layouts.app')

@section('content')
<div class="space-y-12">
    <!-- Hero Section -->
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white p-8 sm:p-12 lg:p-16 shadow-lg">
        <div class="max-w-3xl space-y-6">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-200 border border-indigo-400/30">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                {{ __('sms.landing.platform.badge') }}
            </span>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                {{ __('sms.landing.platform.hero_title') }}
            </h1>

            <p class="text-slate-300 text-base sm:text-lg leading-relaxed max-w-2xl">
                {{ __('sms.landing.platform.hero_subtitle') }}
            </p>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a href="{{ route('onboarding.index') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-bold text-sm shadow-md transition">
                    {{ __('sms.landing.platform.cta_onboard') }}
                </a>
                <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 font-semibold text-sm transition">
                    {{ __('sms.landing.platform.cta_signin') }}
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-4 text-xs text-slate-300">
                <span class="px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">✓ {{ __('sms.landing.platform.trust_rls') }}</span>
                <span class="px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">✓ {{ __('sms.landing.platform.trust_rtl') }}</span>
                <span class="px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">✓ {{ __('sms.landing.platform.trust_vouchers') }}</span>
                <span class="px-3 py-1.5 rounded-lg bg-white/5 border border-white/10">✓ {{ __('sms.landing.platform.trust_hybrid') }}</span>
            </div>
        </div>
    </section>

    <!-- Core Capabilities -->
    <section class="space-y-6">
        <div class="text-center max-w-2xl mx-auto">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">
                {{ __('sms.landing.platform.features_heading') }}
            </h2>
            <p class="text-sm sm:text-base text-slate-500 mt-2">
                {{ __('sms.landing.platform.features_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">👥</div>
                <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.feat_students_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.feat_students_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">💰</div>
                <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.feat_finance_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.feat_finance_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">🗓️</div>
                <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.feat_attendance_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.feat_attendance_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg">🎓</div>
                <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.feat_exams_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.feat_exams_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2">
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg">👔</div>
                <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.feat_staff_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.feat_staff_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-2">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg">🛡️</div>
                <h3 class="text-base font-bold text-slate-900">{{ __('sms.landing.platform.feat_security_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.feat_security_desc') }}</p>
            </div>
        </div>
    </section>

    <!-- Institute Models -->
    <section class="space-y-6">
        <div class="text-center max-w-2xl mx-auto">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">
                {{ __('sms.landing.platform.models_heading') }}
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700">🏫 School</span>
                <h3 class="text-lg font-bold text-slate-900">{{ __('sms.landing.platform.model_school_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.model_school_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700">🎓 Academy</span>
                <h3 class="text-lg font-bold text-slate-900">{{ __('sms.landing.platform.model_academy_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.model_academy_desc') }}</p>
            </div>

            <div class="bg-white rounded-2xl border-2 border-indigo-200 p-6 shadow-sm space-y-3">
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">⚡ Hybrid</span>
                <h3 class="text-lg font-bold text-slate-900">{{ __('sms.landing.platform.model_hybrid_title') }}</h3>
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('sms.landing.platform.model_hybrid_desc') }}</p>
            </div>
        </div>
    </section>

    <!-- Pricing Plans -->
    @if(isset($plans) && $plans->count() > 0)
        @php
            $estimatorPlans = $plans->where('pricing_model', 'base_plus_student')->values();
        @endphp
        <section id="pricing" class="space-y-8">
            <div class="text-center max-w-2xl mx-auto">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">
                    {{ __('sms.landing.platform.pricing_heading') }}
                </h2>
                <p class="text-sm sm:text-base text-slate-500 mt-2">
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
                <button type="button" data-plan-filter="triennial" class="plan-filter-btn px-4 py-2 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100 transition">
                    🔥 {{ __('sms.landing.platform.tab_triennial') }}
                </button>
            </div>

            <!-- Live Per-Student Rent Estimator -->
            @if($estimatorPlans->count() > 0)
                <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm space-y-5">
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

            <div class="grid grid-cols-1 md:grid-cols-2 {{ $plans->count() === 4 ? 'xl:grid-cols-4' : 'lg:grid-cols-3' }} gap-5">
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
                        class="plan-card relative bg-white rounded-2xl border p-6 shadow-sm flex flex-col justify-between gap-6 {{ $plan->promo_price_pkr !== null ? 'border-amber-400 ring-2 ring-amber-200/70' : ($plan->is_featured ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200') }}"
                    >
                        <div class="space-y-3">
                            @if($plan->promo_badge)
                                <div class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $plan->promo_price_pkr !== null ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                    <bdi dir="ltr">{{ $plan->promo_badge }}</bdi>
                                </div>
                            @endif

                            <div class="text-sm font-bold text-indigo-600 uppercase tracking-wider"><bdi dir="ltr">{{ $plan->name }}</bdi></div>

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
                                <div class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                                    {{ __('sms.landing.platform.progressive_range_badge', ['start' => number_format($plan->startingStudentRatePkr()), 'low' => number_format($plan->lowestStudentRatePkr())]) }}
                                </div>
                            @elseif($plan->isPerStudentRent() && (float) $plan->per_student_rate_pkr > 0)
                                <div class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                                    {{ __('sms.landing.platform.per_student_month', ['rate' => number_format((float) $plan->per_student_rate_pkr)]) }}
                                </div>
                            @endif

                            @if($plan->description)
                                <p class="text-xs text-slate-600">{{ $plan->description }}</p>
                            @endif

                            <ul class="space-y-2.5 pt-3 pb-2 text-xs text-slate-700 border-t border-slate-100">
                                @foreach($perks as $perk)
                                    <li>✓ {{ $perk }}</li>
                                @endforeach
                                @if($plan->unlimited_campuses)
                                    <li>
                                        ✓ {{ (float) $plan->extra_campus_rate_pkr > 0
                                            ? __('sms.landing.platform.unlimited_campuses_addon', ['included' => (int) $plan->included_campuses, 'rate' => number_format((float) $plan->extra_campus_rate_pkr)])
                                            : __('sms.landing.platform.unlimited_campuses_free') }}
                                    </li>
                                @else
                                    <li>✓ {{ __('sms.landing.platform.up_to_branches', ['count' => number_format((int) $plan->max_branches)]) }}</li>
                                @endif
                                @if($plan->unlimited_students)
                                    <li>✓ {{ __('sms.landing.platform.unlimited_students') }}</li>
                                @else
                                    <li>✓ {{ __('sms.landing.platform.up_to_students', ['count' => number_format((int) $plan->max_students)]) }}</li>
                                @endif
                                @if(!$plan->unlimited_students)
                                    <li>✓ {{ __('sms.landing.platform.up_to_staff', ['count' => number_format((int) $plan->max_staff)]) }}</li>
                                @endif
                            </ul>
                        </div>

                        <a href="{{ route('onboarding.index', ['plan' => $plan->code]) }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-white text-xs font-bold transition {{ $plan->promo_price_pkr !== null ? 'bg-amber-600 hover:bg-amber-700' : 'bg-slate-900 hover:bg-indigo-600' }}">
                            {{ __('sms.landing.platform.choose_plan') }}
                        </a>
                    </div>
                @endforeach
            </div>

            <p class="text-[11px] text-center text-slate-500 max-w-3xl mx-auto">
                {{ __('sms.landing.platform.promo_fine_print') }}
            </p>
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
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
    @endif

    <!-- Bottom CTA -->
    <section class="rounded-2xl bg-indigo-600 text-white p-8 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 shadow-sm">
        <div class="space-y-1.5">
            <h2 class="text-2xl font-bold">{{ __('sms.landing.platform.cta_banner_title') }}</h2>
            <p class="text-indigo-100 text-sm">{{ __('sms.landing.platform.cta_banner_desc') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('onboarding.index') }}" class="px-5 py-3 rounded-xl bg-white text-indigo-700 hover:bg-indigo-50 font-bold text-sm shadow-sm transition">
                {{ __('sms.landing.platform.cta_onboard') }}
            </a>
            <a href="{{ route('login') }}" class="px-5 py-3 rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white font-semibold text-sm border border-indigo-400/40 transition">
                {{ __('sms.landing.platform.cta_signin') }}
            </a>
        </div>
    </section>
</div>
@endsection
