<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
        <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.super_admin.billing_title') }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ __('sms.super_admin.billing_subtitle') }}</p>
    </div>

    @if($successMessage)
        <div class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 rounded-lg text-sm">✓ {{ $successMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 rounded-lg text-sm">✕ {{ $errorMessage }}</div>
    @endif

    <!-- Assign Plan & Generate Invoice -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-3">
            <label for="billing_tenant" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.select_institute') }}</label>
            <select id="billing_tenant" wire:model.live="selectedTenantId" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}">{{ $t->name }} — {{ ucfirst(str_replace('_', ' ', $t->status)) }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-5">
            <label for="billing_plan" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_subscription_plan') }}</label>
            <select id="billing_plan" wire:model.live="selectedPlanId" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                @foreach($plans as $p)
                    <option value="{{ $p->id }}">{{ $p->formattedSummary() }}</option>
                @endforeach
            </select>
        </div>

        <label class="md:col-span-2 flex items-center gap-2 text-xs font-semibold text-slate-700 pb-2.5">
            <input type="checkbox" wire:model.live="startTrial" class="rounded text-indigo-600">
            {{ __('sms.super_admin.start_trial') }}
        </label>

        <button type="button" wire:click="assignPlanAndGenerateInvoice" class="md:col-span-2 py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-sm">
            {{ __('sms.super_admin.assign_plan_btn') }}
        </button>
    </div>

    <!-- Monthly Usage Billing Runner (Method A Split Billing) -->
    <div class="bg-white rounded-xl shadow-sm border border-emerald-200 p-5 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-emerald-950">{{ __('sms.super_admin.usage_billing_heading') }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('sms.super_admin.usage_billing_desc') }}</p>
        </div>
        <div class="flex flex-wrap items-end gap-2 shrink-0">
            <div>
                <label for="usage_month_input" class="block text-[10px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.super_admin.label_usage_month') }}</label>
                <input id="usage_month_input" type="month" wire:model="usageMonth" dir="ltr" class="px-3 py-2 text-xs border border-slate-300 rounded-lg font-mono">
            </div>
            <button type="button" wire:click="runMonthlyUsageBilling" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-xs">
                {{ __('sms.super_admin.btn_run_usage_billing') }}
            </button>
        </div>
    </div>

    <!-- Payment Verification Queue -->
    <div id="verifications" class="bg-white rounded-xl shadow-sm border border-amber-200 overflow-hidden">
        <div class="p-4 border-b border-amber-200 bg-amber-50 flex items-center justify-between">
            <h2 class="font-bold text-amber-950 text-sm">{{ __('sms.super_admin.verification_queue_heading') }}</h2>
            <span class="px-2 py-0.5 rounded-full bg-amber-200 text-amber-950 text-xs font-bold">{{ $pendingSubmissions->count() }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-600">
                <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_institute_name') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_invoice_no') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_method_ref') }}</th>
                        <th class="py-3 px-4 text-end">{{ __('sms.super_admin.col_total') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.super_admin.col_slip') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingSubmissions as $subm)
                        <tr class="hover:bg-amber-50/40">
                            <td class="py-3 px-4 font-semibold text-slate-900">{{ $subm->tenant?->name ?? '—' }}</td>
                            <td class="py-3 px-4 font-mono" dir="ltr">{{ $subm->invoice?->invoice_number ?? '—' }}</td>
                            <td class="py-3 px-4">
                                <div class="uppercase font-bold text-slate-700">{{ str_replace('_', ' ', $subm->payment_method) }}</div>
                                <div class="font-mono text-[11px] text-slate-500" dir="ltr">{{ $subm->transaction_reference }}</div>
                            </td>
                            <td class="py-3 px-4 text-end font-mono font-bold whitespace-nowrap" dir="ltr">PKR {{ number_format((float) $subm->amount_pkr, 2) }}</td>
                            <td class="py-3 px-4 text-center">
                                @if($subm->proof_path)
                                    <a href="{{ route('super-admin.payment-submissions.proof', $subm) }}" class="text-indigo-600 font-bold hover:underline">
                                        {{ __('sms.super_admin.download_slip') }}
                                    </a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" wire:click="approveSubmission('{{ $subm->id }}')" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold text-[11px]">
                                        {{ __('sms.super_admin.btn_approve_activate') }}
                                    </button>
                                    <button type="button" wire:click="openRejectForm('{{ $subm->id }}')" class="px-2.5 py-1 bg-rose-50 border border-rose-300 text-rose-700 hover:bg-rose-100 rounded font-bold text-[11px]">
                                        {{ __('sms.super_admin.btn_reject') }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">{{ __('sms.super_admin.no_pending_verifications') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rejectingSubmissionId)
            <div class="p-4 border-t border-rose-200 bg-rose-50 flex flex-col sm:flex-row gap-3 items-end">
                <div class="flex-1 w-full">
                    <label class="block text-xs font-semibold text-rose-900 mb-1">{{ __('sms.super_admin.label_rejection_reason') }}</label>
                    <input type="text" wire:model="rejectionReason" placeholder="e.g. Transaction ID not found in bank statement" class="w-full px-3 py-2 text-xs border border-rose-300 rounded-lg bg-white">
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="confirmRejectSubmission" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-xs">
                        {{ __('sms.super_admin.btn_confirm_reject') }}
                    </button>
                    <button type="button" wire:click="cancelRejectForm" class="px-3 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold">
                        {{ __('sms.common.close') }}
                    </button>
                </div>
            </div>
        @endif
    </div>

    <!-- Active Institute Subscriptions -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="font-bold text-slate-900 text-sm">{{ __('sms.super_admin.active_subscriptions') }}</h2>
            <span class="text-xs text-slate-500 font-semibold">{{ $subscriptions->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-600">
                <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_institute_name') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_plan') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_pricing_formula') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.super_admin.col_quotas') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_period') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.common.status') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($subscriptions as $sub)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-semibold text-slate-900">{{ $sub->tenant?->name ?? '—' }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-800"><bdi dir="ltr">{{ $sub->plan?->name ?? '—' }}</bdi></div>
                                @if($sub->plan)
                                    <div class="text-[10px] text-slate-500">{{ $sub->plan->billingCycleLabel() }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap" dir="ltr">
                                @if($sub->plan)
                                    <span class="font-mono font-semibold">PKR {{ number_format((float) $sub->plan->price_pkr, 0) }}</span>
                                    @if($sub->plan->hasProgressiveSlabs())
                                        <span class="text-emerald-700 font-mono text-[11px]"> + {{ number_format($sub->plan->startingStudentRatePkr(), 0) }}→{{ number_format($sub->plan->lowestStudentRatePkr(), 0) }}/stu</span>
                                    @elseif($sub->plan->isPerStudentRent() && (float) $sub->plan->per_student_rate_pkr > 0)
                                        <span class="text-emerald-700 font-mono text-[11px]"> + {{ number_format((float) $sub->plan->per_student_rate_pkr, 0) }}/stu/mo</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap" dir="ltr">
                                {{ $sub->hasUnlimitedBranches() ? __('sms.super_admin.unlimited_label') : $sub->effectiveMaxBranches() }}
                                /
                                {{ $sub->hasUnlimitedStudents() ? __('sms.super_admin.unlimited_label') : number_format($sub->effectiveMaxStudents()) }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap font-mono text-[11px]" dir="ltr">
                                <div>{{ $sub->current_period_start?->format('Y-m-d') ?? '—' }} → {{ $sub->current_period_end?->format('Y-m-d') ?? '—' }}</div>
                                @if($sub->isInGracePeriod())
                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-sans font-bold text-[10px]">
                                        Grace → {{ $sub->grace_until->format('Y-m-d') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ in_array($sub->status, ['active']) ? 'bg-emerald-100 text-emerald-800' : (in_array($sub->status, ['trial', 'past_due', 'pending_verification']) ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                    {{ str_replace('_', ' ', $sub->status) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" wire:click="openGraceForm('{{ $sub->id }}')" class="text-amber-700 font-bold hover:underline">
                                        {{ __('sms.super_admin.btn_grant_grace') }}
                                    </button>
                                    <button type="button" wire:click="openQuotaForm('{{ $sub->id }}')" class="text-indigo-600 font-bold hover:underline">
                                        {{ __('sms.super_admin.btn_edit_quotas') }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400">{{ __('sms.super_admin.no_subscriptions') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($graceSubId)
            <div class="p-4 border-t border-amber-200 bg-amber-50 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-amber-900 mb-1">{{ __('sms.super_admin.label_grace_days') }}</label>
                    <input type="number" min="1" max="90" wire:model="graceDays" dir="ltr" class="w-full px-3 py-2 text-xs border border-amber-300 rounded-lg bg-white font-mono">
                </div>
                <div class="sm:col-span-7">
                    <label class="block text-xs font-semibold text-amber-900 mb-1">{{ __('sms.super_admin.label_grace_reason') }}</label>
                    <input type="text" wire:model="graceReason" placeholder="e.g. Cheque clearing approved by accounts" class="w-full px-3 py-2 text-xs border border-amber-300 rounded-lg bg-white">
                </div>
                <div class="sm:col-span-3 flex gap-2">
                    <button type="button" wire:click="applyGracePeriod" class="flex-1 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-lg text-xs">
                        {{ __('sms.super_admin.btn_save_grace') }}
                    </button>
                    <button type="button" wire:click="cancelGraceForm" class="px-3 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold">
                        {{ __('sms.common.close') }}
                    </button>
                </div>
            </div>
        @endif

        @if($quotaSubId)
            <div class="p-4 border-t border-indigo-200 bg-indigo-50 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-4">
                    <label class="block text-xs font-semibold text-indigo-900 mb-1">{{ __('sms.super_admin.label_custom_branches') }}</label>
                    <input type="number" min="1" wire:model="customMaxBranches" placeholder="Leave blank for plan default" dir="ltr" class="w-full px-3 py-2 text-xs border border-indigo-300 rounded-lg bg-white font-mono">
                </div>
                <div class="sm:col-span-5">
                    <label class="block text-xs font-semibold text-indigo-900 mb-1">{{ __('sms.super_admin.label_custom_students') }}</label>
                    <input type="number" min="1" wire:model="customMaxStudents" placeholder="Leave blank for plan default" dir="ltr" class="w-full px-3 py-2 text-xs border border-indigo-300 rounded-lg bg-white font-mono">
                </div>
                <div class="sm:col-span-3 flex gap-2">
                    <button type="button" wire:click="saveCustomQuotas" class="flex-1 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-xs">
                        {{ __('sms.common.save_changes') }}
                    </button>
                    <button type="button" wire:click="cancelQuotaForm" class="px-3 py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold">
                        {{ __('sms.common.close') }}
                    </button>
                </div>
            </div>
        @endif
    </div>

    <!-- Recent Subscription Invoices -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex flex-wrap gap-2 justify-between items-center">
            <h2 class="font-bold text-slate-900 text-sm">{{ __('sms.super_admin.recent_invoices') }}</h2>
            <label for="billing_payment_method" class="sr-only">Payment Method</label>
            <select id="billing_payment_method" wire:model.live="paymentMethod" class="text-xs px-2.5 py-1.5 border border-slate-300 rounded">
                <option value="1bill">1Link 1Bill</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="jazzcash">JazzCash</option>
                <option value="easypaisa">Easypaisa</option>
                <option value="card">Card</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-600">
                <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_invoice_no') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.super_admin.col_type') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_institute_name') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_plan') }}</th>
                        <th class="py-3 px-4 text-end">{{ __('sms.super_admin.col_total') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.common.status') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('sms.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900" dir="ltr">{{ $inv->invoice_number }}</td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $inv->invoice_type === 'monthly_usage' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($inv->invoice_type === 'base_term' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $inv->typeLabel() }}
                                </span>
                                @if($inv->invoice_type === 'monthly_usage')
                                    <div class="text-[10px] text-slate-500 font-mono mt-0.5" dir="ltr">
                                        {{ number_format($inv->active_student_count) }} stu{{ $inv->extra_campus_count > 0 ? ' • +' . $inv->extra_campus_count . ' campus' : '' }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-semibold">{{ $inv->tenant->name ?? '—' }}</td>
                            <td class="py-3 px-4"><bdi dir="ltr">{{ $inv->subscription->plan->name ?? '—' }}</bdi></td>
                            <td class="py-3 px-4 text-end font-mono font-bold whitespace-nowrap" dir="ltr">PKR {{ number_format($inv->total_amount_pkr, 2) }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $inv->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $inv->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($inv->status === 'unpaid')
                                    <button type="button" wire:click="markInvoicePaid('{{ $inv->id }}')" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold text-[11px]">
                                        {{ __('sms.super_admin.mark_paid') }}
                                    </button>
                                @else
                                    <span class="text-slate-400">{{ __('sms.super_admin.settled') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">{{ __('sms.super_admin.no_invoices') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
