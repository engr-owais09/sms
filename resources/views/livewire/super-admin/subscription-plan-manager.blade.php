<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.super_admin.plans_title') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('sms.super_admin.plans_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="seedFlexibleCatalog" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm">
                {{ __('sms.super_admin.load_flexible_plans') }}
            </button>
            <button type="button" wire:click="seedDefaults" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-bold">
                {{ __('sms.super_admin.restore_standard_plans') }}
            </button>
        </div>
    </div>

    @if($successMessage)
        <div class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 rounded-lg text-sm">✓ {{ $successMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 rounded-lg text-sm">✕ {{ $errorMessage }}</div>
    @endif

    <div class="space-y-6">
        <!-- Configured Plans Table (Full Width — Zero Clipping) -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ __('sms.super_admin.plans_table_heading') }}</h2>
                <span class="text-xs text-slate-500 font-semibold">{{ $plans->count() }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-slate-600">
                    <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_plan') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_term_model') }}</th>
                            <th class="py-3 px-4 text-end">{{ __('sms.super_admin.col_base_price') }}</th>
                            <th class="py-3 px-4 text-end">{{ __('sms.super_admin.col_per_student') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('sms.super_admin.col_quotas') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('sms.common.status') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('sms.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($plans as $plan)
                            <tr class="hover:bg-slate-50 {{ !$plan->is_active ? 'opacity-65' : '' }}">
                                <td class="py-3 px-4 min-w-[220px]">
                                    <div class="font-semibold text-slate-900"><bdi dir="ltr">{{ $plan->name }}</bdi></div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span dir="ltr" class="font-mono text-[10px] text-slate-400">{{ $plan->code }}</span>
                                        @if($plan->subscriptions_count > 0)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold whitespace-nowrap">
                                                {{ $plan->subscriptions_count }} {{ __('sms.super_admin.assigned_suffix') }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($plan->promo_badge)
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap {{ $plan->promo_price_pkr !== null ? 'bg-amber-100 text-amber-800' : 'bg-indigo-50 text-indigo-700' }}">
                                            <bdi dir="ltr">{{ $plan->promo_badge }}</bdi>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ $plan->billingCycleLabel() }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $plan->pricingModelLabel() }}</div>
                                </td>
                                <td class="py-3 px-4 text-end font-mono font-bold whitespace-nowrap" dir="ltr">
                                    <div>PKR {{ number_format($plan->price_pkr, 0) }}</div>
                                    @if($plan->durationMonths() > 1)
                                        <div class="text-[10px] text-emerald-700 font-medium">
                                            PKR {{ number_format($plan->effectiveMonthlyBasePkr(), 0) }}/mo
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-end font-mono whitespace-nowrap" dir="ltr">
                                    @if($plan->hasProgressiveSlabs())
                                        <div class="font-bold text-emerald-700">PKR {{ number_format($plan->startingStudentRatePkr(), 0) }}→{{ number_format($plan->lowestStudentRatePkr(), 0) }}/mo</div>
                                        @if((float) $plan->extra_campus_rate_pkr > 0)
                                            <div class="text-[10px] text-slate-500">{{ __('sms.super_admin.extra_campus_short', ['rate' => number_format((float) $plan->extra_campus_rate_pkr, 0)]) }}</div>
                                        @endif
                                    @elseif((float) $plan->per_student_rate_pkr > 0)
                                        PKR {{ number_format($plan->per_student_rate_pkr, 0) }}/mo
                                    @else
                                        <span class="font-sans text-[11px] text-slate-400">{{ __('sms.super_admin.included') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap" dir="ltr">
                                    @if($plan->unlimited_campuses || $plan->unlimited_students)
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                            {{ $plan->unlimited_campuses ? __('sms.super_admin.unlimited_label') : $plan->max_branches }}
                                            /
                                            {{ $plan->unlimited_students ? __('sms.super_admin.unlimited_label') : number_format($plan->max_students) }}
                                        </span>
                                    @else
                                        {{ $plan->max_branches }} / {{ number_format($plan->max_students) }}
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $plan->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $plan->is_active ? __('sms.super_admin.status_visible') : __('sms.super_admin.status_hidden') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2.5">
                                        <button type="button" wire:click="editPlan('{{ $plan->id }}')" class="text-indigo-600 font-bold hover:underline">
                                            {{ __('sms.common.edit') }}
                                        </button>
                                        <button type="button" wire:click="toggleActive('{{ $plan->id }}')" class="{{ $plan->is_active ? 'text-amber-700' : 'text-emerald-700' }} font-bold hover:underline">
                                            {{ $plan->is_active ? __('sms.super_admin.btn_hide') : __('sms.super_admin.btn_activate') }}
                                        </button>
                                        @if($plan->subscriptions_count === 0)
                                            <button type="button" wire:click="deletePlan('{{ $plan->id }}')" class="text-rose-600 font-bold hover:underline">
                                                {{ __('sms.common.delete') }}
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">{{ __('sms.super_admin.no_plans') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Create / Edit Plan Form -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-2">
                {{ $editingPlanId ? __('sms.super_admin.edit_plan_heading') : __('sms.super_admin.create_plan_heading') }}
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="plan_code" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_plan_code') }}</label>
                    <input id="plan_code" type="text" wire:model.live="code" dir="ltr" placeholder="flex_yearly" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                </div>

                <div>
                    <label for="plan_name" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_plan_name') }}</label>
                    <input id="plan_name" type="text" wire:model.live="name" placeholder="Smart Annual Saver (1-Year)" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                </div>

                <div>
                    <label for="plan_cycle" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_billing_term') }}</label>
                    <select id="plan_cycle" wire:model.live="billingCycle" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                        <option value="monthly">Monthly (1 month)</option>
                        <option value="yearly">1 Year (12 months)</option>
                        <option value="biennial">2 Years (24 months)</option>
                        <option value="triennial">3 Years (36 months)</option>
                    </select>
                </div>

                <div>
                    <label for="plan_model" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_pricing_model') }}</label>
                    <select id="plan_model" wire:model.live="pricingModel" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                        <option value="flat_overage">Fixed Package</option>
                        <option value="base_plus_student">Base Fee + Per-Student Rent</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="plan_desc" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_plan_desc') }}</label>
                    <input id="plan_desc" type="text" wire:model.live="description" placeholder="Clear one-line summary shown to schools" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                </div>

                <div class="md:col-span-2">
                    <label for="plan_badge" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_promo_badge') }}</label>
                    <input id="plan_badge" type="text" wire:model.live="promoBadge" placeholder="e.g. Rs. 1 First Month • Save 38%" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                </div>

                <div>
                    <label for="plan_base" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_base_fee') }}</label>
                    <input id="plan_base" type="number" wire:model.live="pricePkr" dir="ltr" placeholder="2500" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                </div>
                <div>
                    <label for="plan_student_rate" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_per_student_rate') }}</label>
                    <input id="plan_student_rate" type="number" wire:model.live="perStudentRatePkr" dir="ltr" placeholder="40" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                </div>
                <div>
                    <label for="plan_promo_price" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_promo_price') }}</label>
                    <input id="plan_promo_price" type="number" wire:model.live="promoPricePkr" dir="ltr" placeholder="e.g. 1" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                </div>
                <div>
                    <label for="plan_discount" class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_discount_pct') }}</label>
                    <input id="plan_discount" type="number" step="0.5" wire:model.live="discountPercentage" dir="ltr" placeholder="e.g. 20" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                </div>

                <div>
                    <label for="plan_included_campuses" class="block text-[10px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_included_campuses') }}</label>
                    <input id="plan_included_campuses" type="number" min="1" wire:model.live="includedCampuses" dir="ltr" class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                </div>
                <div>
                    <label for="plan_extra_campus" class="block text-[10px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_extra_campus_rate') }}</label>
                    <input id="plan_extra_campus" type="number" min="0" wire:model.live="extraCampusRatePkr" dir="ltr" class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 pt-4">
                    <input type="checkbox" wire:model.live="unlimitedCampuses" class="rounded text-indigo-600">
                    {{ __('sms.super_admin.label_unlimited_campuses') }}
                </label>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 pt-4">
                    <input type="checkbox" wire:model.live="unlimitedStudents" class="rounded text-indigo-600">
                    {{ __('sms.super_admin.label_unlimited_students') }}
                </label>

                @if($pricingModel === 'base_plus_student')
                    <div class="md:col-span-2 lg:col-span-4 p-4 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-3">
                        <div class="text-xs font-bold text-emerald-900">{{ __('sms.super_admin.slabs_heading') }}</div>
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-[10px] font-semibold text-emerald-800 mb-1">{{ __('sms.super_admin.slab_1_200') }}</label>
                                <input type="number" min="0" wire:model.live="slab1Rate" dir="ltr" class="w-full px-2.5 py-1.5 text-xs border border-emerald-300 rounded-lg bg-white font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-emerald-800 mb-1">{{ __('sms.super_admin.slab_201_500') }}</label>
                                <input type="number" min="0" wire:model.live="slab2Rate" dir="ltr" class="w-full px-2.5 py-1.5 text-xs border border-emerald-300 rounded-lg bg-white font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-emerald-800 mb-1">{{ __('sms.super_admin.slab_501_1000') }}</label>
                                <input type="number" min="0" wire:model.live="slab3Rate" dir="ltr" class="w-full px-2.5 py-1.5 text-xs border border-emerald-300 rounded-lg bg-white font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-emerald-800 mb-1">{{ __('sms.super_admin.slab_1001_plus') }}</label>
                                <input type="number" min="0" wire:model.live="slab4Rate" dir="ltr" class="w-full px-2.5 py-1.5 text-xs border border-emerald-300 rounded-lg bg-white font-mono">
                            </div>
                        </div>
                    </div>
                @endif

                <div>
                    <label for="plan_branches" class="block text-[10px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_max_campuses') }}</label>
                    <input id="plan_branches" type="number" wire:model.live="maxBranches" dir="ltr" @disabled($unlimitedCampuses) class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-lg font-mono disabled:bg-slate-100 disabled:text-slate-400">
                </div>
                <div>
                    <label for="plan_students" class="block text-[10px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_max_students') }}</label>
                    <input id="plan_students" type="number" wire:model.live="maxStudents" dir="ltr" @disabled($unlimitedStudents) class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-lg font-mono disabled:bg-slate-100 disabled:text-slate-400">
                </div>
                <div>
                    <label for="plan_staff" class="block text-[10px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_max_staff') }}</label>
                    <input id="plan_staff" type="number" wire:model.live="maxStaff" dir="ltr" class="w-full px-2.5 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                </div>
                <div class="flex items-end gap-2">
                    <button type="button" wire:click="createPlan" class="flex-1 py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-sm">
                        {{ $editingPlanId ? __('sms.super_admin.btn_update_plan') : __('sms.super_admin.btn_save_plan') }}
                    </button>
                    @if($editingPlanId)
                        <button type="button" wire:click="cancelEdit" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-sm">
                            {{ __('sms.common.close') }}
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
