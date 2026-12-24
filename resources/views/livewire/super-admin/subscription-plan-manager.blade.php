<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.super_admin.plans_title') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('sms.super_admin.plans_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="seedFlexibleCatalog" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm">
                ✨ Seed Flexible &amp; Multi-Year Plans
            </button>
            <button type="button" wire:click="seedDefaults" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-bold">
                ⚡ Seed Default Tiers
            </button>
        </div>
    </div>

    @if($successMessage)
        <div class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 rounded-lg text-sm">✓ {{ $successMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 rounded-lg text-sm">✕ {{ $errorMessage }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
            <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-2">Create Plan Tier</h2>
            <input type="text" wire:model.live="code" placeholder="Code (e.g. flex_yearly)" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
            <input type="text" wire:model.live="name" placeholder="Display Name" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">

            <div class="grid grid-cols-2 gap-2">
                <select wire:model.live="billingCycle" class="px-3 py-2 text-xs border border-slate-300 rounded-lg">
                    <option value="monthly">Monthly (1 mo)</option>
                    <option value="yearly">1 Year (Yearly)</option>
                    <option value="biennial">2 Years (Biennial)</option>
                    <option value="triennial">3 Years (Triennial)</option>
                </select>
                <select wire:model.live="pricingModel" class="px-3 py-2 text-xs border border-slate-300 rounded-lg">
                    <option value="flat_overage">Fixed Tier + Overage</option>
                    <option value="base_plus_student">Base + Per-Student Rent</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Cycle Base (PKR)</label>
                    <input type="number" wire:model.live="pricePkr" placeholder="Base PKR" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Per-Student / Mo</label>
                    <input type="number" wire:model.live="perStudentRatePkr" placeholder="PKR / stu / mo" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Promo Price (PKR)</label>
                    <input type="number" wire:model.live="promoPricePkr" placeholder="e.g. 1 (optional)" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Discount %</label>
                    <input type="number" step="0.5" wire:model.live="discountPercentage" placeholder="e.g. 20" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                </div>
            </div>

            <input type="text" wire:model.live="promoBadge" placeholder="Promo Badge (e.g. Rs. 1 First Month • Save 38%)" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">

            <div class="grid grid-cols-3 gap-2">
                <input type="number" wire:model.live="maxBranches" placeholder="Branches" class="px-2.5 py-2 text-xs border border-slate-300 rounded-lg">
                <input type="number" wire:model.live="maxStudents" placeholder="Students" class="px-2.5 py-2 text-xs border border-slate-300 rounded-lg">
                <input type="number" wire:model.live="maxStaff" placeholder="Staff" class="px-2.5 py-2 text-xs border border-slate-300 rounded-lg">
            </div>

            <button type="button" wire:click="createPlan" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-sm">
                Save Plan
            </button>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Plan</th>
                            <th class="py-3 px-4">Cycle / Model</th>
                            <th class="py-3 px-4 text-right">Base (PKR)</th>
                            <th class="py-3 px-4 text-right">Per Student / Mo</th>
                            <th class="py-3 px-4 text-center">Quotas (Br / Stu)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($plans as $plan)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900">{{ $plan->name }}</div>
                                    <div class="font-mono text-[10px] text-slate-400">{{ $plan->code }}</div>
                                    @if($plan->promo_badge)
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $plan->promo_price_pkr !== null ? 'bg-amber-100 text-amber-800' : 'bg-indigo-50 text-indigo-700' }}">
                                            {{ $plan->promo_badge }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="uppercase font-semibold text-slate-700">{{ $plan->billing_cycle }} ({{ $plan->durationMonths() }}m)</div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ $plan->isPerStudentRent() ? 'Base + Per-Student Rent' : 'Fixed Tier + Overage' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold whitespace-nowrap">
                                    <div>PKR {{ number_format($plan->price_pkr, 0) }}</div>
                                    @if($plan->durationMonths() > 1)
                                        <div class="text-[10px] text-emerald-700 font-medium">
                                            PKR {{ number_format($plan->effectiveMonthlyBasePkr(), 0) }}/mo
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-mono whitespace-nowrap">
                                    {{ (float) $plan->per_student_rate_pkr > 0 ? 'PKR ' . number_format($plan->per_student_rate_pkr, 0) : '—' }}
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">{{ $plan->max_branches }} / {{ number_format($plan->max_students) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">No subscription plans configured.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
