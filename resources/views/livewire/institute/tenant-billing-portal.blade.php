<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.tenant_billing.title') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('sms.tenant_billing.subtitle') }}</p>
        </div>

        @if($subscription)
            <span class="px-3 py-1.5 rounded-full text-xs font-bold uppercase {{ $subscription->status === 'active' ? 'bg-emerald-100 text-emerald-800' : (in_array($subscription->status, ['trial', 'past_due', 'pending_verification']) ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800') }}">
                {{ str_replace('_', ' ', $subscription->status) }}
            </span>
        @endif
    </div>

    @if($successMessage)
        <div class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 rounded-lg text-sm">✓ {{ $successMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 rounded-lg text-sm">✕ {{ $errorMessage }}</div>
    @endif

    @if($subscription && $subscription->plan)
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">{{ __('sms.tenant_billing.current_plan') }}</div>
                <div class="mt-2 text-lg font-bold text-slate-900"><bdi dir="ltr">{{ $subscription->plan->name }}</bdi></div>
                <div class="text-xs text-slate-500 mt-0.5">{{ $subscription->plan->billingCycleLabel() }} · <span dir="ltr" class="font-mono">PKR {{ number_format((float) $subscription->plan->price_pkr, 0) }}</span></div>
                @if($subscription->current_period_end)
                    <div class="text-[11px] font-mono text-indigo-600 mt-2" dir="ltr">{{ __('sms.tenant_billing.renews_on') }}: {{ $subscription->current_period_end->format('Y-m-d') }}</div>
                @endif
                @if($subscription->isInGracePeriod())
                    <div class="mt-1 inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">
                        Grace → {{ $subscription->grace_until->format('Y-m-d') }}
                    </div>
                @endif
            </div>

            @php
                $branchMax = $subscription->effectiveMaxBranches();
                $studentMax = $subscription->effectiveMaxStudents();
                $staffMax = (int) $subscription->plan->max_staff;
            @endphp

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">{{ __('sms.tenant_billing.quota_campuses') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 font-mono" dir="ltr">{{ $branchesUsed }} / {{ $branchMax }}</div>
                <div class="mt-2 h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, round(($branchesUsed / max(1, $branchMax)) * 100)) }}%"></div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">{{ __('sms.tenant_billing.quota_students') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 font-mono" dir="ltr">{{ number_format($studentsUsed) }} / {{ number_format($studentMax) }}</div>
                <div class="mt-2 h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-600 rounded-full" style="width: {{ min(100, round(($studentsUsed / max(1, $studentMax)) * 100)) }}%"></div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">{{ __('sms.tenant_billing.quota_staff') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 font-mono" dir="ltr">{{ $staffUsed }} / {{ $staffMax }}</div>
                <div class="mt-2 h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-purple-600 rounded-full" style="width: {{ min(100, round(($staffUsed / max(1, $staffMax)) * 100)) }}%"></div>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Submit Payment Proof Form -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-2">{{ __('sms.tenant_billing.submit_proof_heading') }}</h2>

            @if($unpaidInvoices->isEmpty())
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs">
                    {{ __('sms.tenant_billing.no_unpaid_invoices') }}
                </div>
            @else
                <form wire:submit="submitProof" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.tenant_billing.label_invoice') }}</label>
                        <select wire:model="selectedInvoiceId" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                            @foreach($unpaidInvoices as $uinv)
                                <option value="{{ $uinv->id }}">{{ $uinv->invoice_number }} — PKR {{ number_format((float) $uinv->total_amount_pkr, 0) }}</option>
                            @endforeach
                        </select>
                        @error('selectedInvoiceId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.tenant_billing.label_method') }}</label>
                        <select wire:model="paymentMethod" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                            <option value="1bill">1Link 1Bill</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.tenant_billing.label_reference') }}</label>
                        <input type="text" wire:model="transactionReference" dir="ltr" placeholder="e.g. TXN-88776655" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                        @error('transactionReference') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.tenant_billing.label_proof_file') }}</label>
                        <input type="file" wire:model="proofFile" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600">
                        @error('proofFile') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.common.remarks') }}</label>
                        <textarea wire:model="notes" rows="2" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg"></textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-sm">
                        {{ __('sms.tenant_billing.btn_submit_proof') }}
                    </button>
                </form>
            @endif
        </div>

        <!-- Invoice History -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ __('sms.tenant_billing.invoices_heading') }}</h2>
                <span class="text-xs text-slate-500 font-semibold">{{ $invoices->count() }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-slate-600">
                    <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_invoice_no') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_period') }}</th>
                            <th class="py-3 px-4 text-end">{{ __('sms.super_admin.col_total') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('sms.common.status') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('sms.tenant_billing.col_verification') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($invoices as $inv)
                            @php
                                $latestSubmission = $inv->submissions->sortByDesc('created_at')->first();
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900" dir="ltr">{{ $inv->invoice_number }}</td>
                                <td class="py-3 px-4 font-mono text-[11px] whitespace-nowrap" dir="ltr">
                                    {{ $inv->billing_period_start?->format('Y-m-d') }} → {{ $inv->billing_period_end?->format('Y-m-d') }}
                                </td>
                                <td class="py-3 px-4 text-end font-mono font-bold whitespace-nowrap" dir="ltr">
                                    PKR {{ number_format((float) $inv->total_amount_pkr, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $inv->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $inv->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-[11px]">
                                    @if($latestSubmission)
                                        <span class="font-bold uppercase {{ $latestSubmission->status === 'approved' ? 'text-emerald-700' : ($latestSubmission->status === 'rejected' ? 'text-rose-700' : 'text-amber-700') }}">
                                            {{ $latestSubmission->status }}
                                        </span>
                                        <span class="font-mono text-slate-500 ms-1" dir="ltr">({{ $latestSubmission->transaction_reference }})</span>
                                        @if($latestSubmission->status === 'rejected' && $latestSubmission->rejection_reason)
                                            <div class="text-rose-600 mt-0.5">{{ $latestSubmission->rejection_reason }}</div>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">{{ __('sms.super_admin.no_invoices') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
