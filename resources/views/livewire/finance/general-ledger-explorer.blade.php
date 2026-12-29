<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                {{ __('sms.ledger.title') }}
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ __('sms.ledger.subtitle') }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if($activeTab === 'trial_balance')
                <button type="button" wire:click="exportTrialBalanceCsv" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    📥 {{ __('sms.ledger.export_trial_balance') }}
                </button>
            @elseif($activeTab === 'income_statement')
                <button type="button" wire:click="exportIncomeStatementCsv" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    📥 {{ __('sms.ledger.export_pnl') }}
                </button>
            @elseif($activeTab === 'collections')
                <button type="button" wire:click="exportCollectionsCsv" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    📥 {{ __('sms.ledger.export_collections') }}
                </button>
            @else
                <button type="button" wire:click="exportDefaultersCsv" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    📥 {{ __('sms.ledger.export_defaulters') }}
                </button>
            @endif
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="flex flex-wrap border-b border-slate-200 bg-white px-4 rounded-t-xl">
        <button type="button" wire:click="$set('activeTab', 'trial_balance')" class="py-3 px-4 text-sm font-semibold border-b-2 transition {{ $activeTab === 'trial_balance' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            📊 {{ __('sms.ledger.tab_trial_balance') }}
        </button>
        <button type="button" wire:click="$set('activeTab', 'income_statement')" class="py-3 px-4 text-sm font-semibold border-b-2 transition {{ $activeTab === 'income_statement' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            💹 {{ __('sms.ledger.tab_pnl') }}
        </button>
        <button type="button" wire:click="$set('activeTab', 'collections')" class="py-3 px-4 text-sm font-semibold border-b-2 transition {{ $activeTab === 'collections' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            💰 {{ __('sms.ledger.tab_collections') }}
        </button>
        <button type="button" wire:click="$set('activeTab', 'defaulters')" class="py-3 px-4 text-sm font-semibold border-b-2 transition {{ $activeTab === 'defaulters' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            ⏳ {{ __('sms.ledger.tab_defaulters') }}
        </button>
    </div>

    @if($activeTab === 'trial_balance')
        <!-- Trial Balance View -->
        <div class="space-y-6">
            <!-- Equilibrium Status Bar -->
            <div class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $tbData['isBalanced'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                <div class="flex items-center gap-2">
                    <span class="text-lg">{{ $tbData['isBalanced'] ? '⚖️' : '⚠️' }}</span>
                    <div>
                        <span class="font-bold text-sm">
                            {{ $tbData['isBalanced'] ? __('sms.ledger.balanced_msg') : __('sms.ledger.unbalanced_msg') }}
                        </span>
                        <p class="text-xs opacity-80">
                            {{ __('sms.ledger.total_debits') }} PKR {{ number_format($tbData['totalDebits'], 2) }} | 
                            {{ __('sms.ledger.total_credits') }} PKR {{ number_format($tbData['totalCredits'], 2) }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <select wire:model.live="selectedFiscalYearId" class="text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-800 font-medium">
                        <option value="">{{ __('sms.ledger.all_fiscal_years') }}</option>
                        @foreach($fiscalYears as $fy)
                            <option value="{{ $fy->id }}">{{ $fy->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Chart of Accounts Trial Balance Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">{{ __('sms.ledger.col_code') }}</th>
                                <th class="py-3 px-4">{{ __('sms.ledger.col_title') }}</th>
                                <th class="py-3 px-4">{{ __('sms.ledger.col_type') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('sms.ledger.col_debit') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('sms.ledger.col_credit') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('sms.ledger.col_balance') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($tbData['accounts'] as $acc)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono font-bold text-slate-900">{{ $acc['code'] }}</td>
                                    <td class="py-2.5 px-4 font-medium text-slate-800">{{ $acc['name'] }}</td>
                                    <td class="py-2.5 px-4 uppercase text-[10px] text-slate-500 font-semibold">{{ $acc['type'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono font-medium {{ $acc['debit'] > 0 ? 'text-slate-900' : 'text-slate-400' }}" dir="ltr">
                                        {{ number_format($acc['debit'], 2) }}
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono font-medium {{ $acc['credit'] > 0 ? 'text-slate-900' : 'text-slate-400' }}" dir="ltr">
                                        {{ number_format($acc['credit'], 2) }}
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono font-bold {{ $acc['net_balance'] < 0 ? 'text-rose-600' : 'text-slate-900' }}" dir="ltr">
                                        {{ number_format($acc['net_balance'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-400">
                                        {{ $isRtl ? 'کوئی کھاتہ دستیاب نہیں۔' : 'No chart of accounts found.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-slate-100 font-bold text-slate-900 border-t-2 border-slate-300">
                            <tr>
                                <td colspan="3" class="py-3 px-4 uppercase tracking-wider text-right">
                                    {{ $isRtl ? 'میزان کل:' : 'Grand Totals:' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-sm" dir="ltr">
                                    PKR {{ number_format($tbData['totalDebits'], 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-sm" dir="ltr">
                                    PKR {{ number_format($tbData['totalCredits'], 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-sm {{ $tbData['isBalanced'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $tbData['isBalanced'] ? 'BALANCED' : 'OUT OF BALANCE' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @elseif($activeTab === 'defaulters')
        <!-- Defaulters Aging View -->
        <div class="space-y-6">
            <!-- Aging Bucket Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 cursor-pointer hover:border-indigo-400 transition" wire:click="$set('agingBucket', 'all')">
                    <span class="text-xs uppercase font-semibold text-slate-500 block">Total Overdue</span>
                    <span class="text-xl font-bold text-slate-900 mt-1 block">PKR {{ number_format($defaultersData['summary']['total'], 2) }}</span>
                    <span class="text-[10px] text-slate-400 mt-1 block">All overdue invoices</span>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 cursor-pointer hover:border-amber-400 transition" wire:click="$set('agingBucket', 'current')">
                    <span class="text-xs uppercase font-semibold text-amber-600 block">Current (0-30 Days)</span>
                    <span class="text-xl font-bold text-amber-900 mt-1 block">PKR {{ number_format($defaultersData['summary']['current'], 2) }}</span>
                    <span class="text-[10px] text-slate-400 mt-1 block">Recently overdue</span>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 cursor-pointer hover:border-orange-400 transition" wire:click="$set('agingBucket', '30_60')">
                    <span class="text-xs uppercase font-semibold text-orange-600 block">31-60 Days</span>
                    <span class="text-xl font-bold text-orange-900 mt-1 block">PKR {{ number_format($defaultersData['summary']['30_60'], 2) }}</span>
                    <span class="text-[10px] text-slate-400 mt-1 block">1-2 months overdue</span>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 cursor-pointer hover:border-rose-400 transition" wire:click="$set('agingBucket', '60_90')">
                    <span class="text-xs uppercase font-semibold text-rose-600 block">61-90 Days</span>
                    <span class="text-xl font-bold text-rose-900 mt-1 block">PKR {{ number_format($defaultersData['summary']['60_90'], 2) }}</span>
                    <span class="text-[10px] text-slate-400 mt-1 block">2-3 months overdue</span>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-rose-200 bg-rose-50/40 p-4 cursor-pointer hover:border-rose-500 transition" wire:click="$set('agingBucket', '90_plus')">
                    <span class="text-xs uppercase font-semibold text-rose-700 block">90+ Days Critical</span>
                    <span class="text-xl font-bold text-rose-900 mt-1 block">PKR {{ number_format($defaultersData['summary']['90_plus'], 2) }}</span>
                    <span class="text-[10px] text-rose-600 mt-1 block">Severe default</span>
                </div>
            </div>

            <!-- Invoices Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">{{ $isRtl ? 'واؤچر نمبر' : 'Voucher #' }}</th>
                                <th class="py-3 px-4">{{ $isRtl ? 'داخلہ نمبر' : 'Admission #' }}</th>
                                <th class="py-3 px-4">{{ $isRtl ? 'طالب علم' : 'Student' }}</th>
                                <th class="py-3 px-4">{{ $isRtl ? 'آخری تاریخ' : 'Due Date' }}</th>
                                <th class="py-3 px-4 text-center">{{ $isRtl ? 'تاخیر کے دن' : 'Days Overdue' }}</th>
                                <th class="py-3 px-4">{{ $isRtl ? 'عمر بندی' : 'Aging Category' }}</th>
                                <th class="py-3 px-4 text-right">{{ $isRtl ? 'واجب الادا بقایا' : 'Outstanding Balance' }}</th>
                                <th class="py-3 px-4 text-center">{{ __('sms.ledger.col_statement') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($defaultersData['records'] as $r)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono font-medium text-slate-900">{{ $r['invoice_number'] }}</td>
                                    <td class="py-2.5 px-4 font-mono text-slate-700">{{ $r['admission_number'] }}</td>
                                    <td class="py-2.5 px-4 font-semibold text-slate-900">{{ $r['student_name'] }}</td>
                                    <td class="py-2.5 px-4">{{ $r['due_date'] }}</td>
                                    <td class="py-2.5 px-4 text-center font-bold text-rose-600">{{ $r['days_overdue'] }} d</td>
                                    <td class="py-2.5 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $r['bucket'] === '90_plus' ? 'bg-rose-100 text-rose-800' : ($r['bucket'] === '60_90' ? 'bg-orange-100 text-orange-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ str_replace('_', '-', $r['bucket']) }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">
                                        PKR {{ number_format($r['balance'], 2) }}
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        <a href="{{ route('tenant.finance.student-statement', $r['student_id']) }}" target="_blank" class="text-indigo-600 font-bold hover:underline">
                                            {{ __('sms.ledger.view_statement') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-slate-400">
                                        {{ $isRtl ? 'کوئی نا دہندہ واؤچر نہیں ملا۔' : 'No overdue invoices matching filter.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if($activeTab === 'income_statement')
        <div class="space-y-6">
            <div class="flex justify-end">
                <select wire:model.live="selectedFiscalYearId" class="text-xs px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 font-medium">
                    <option value="">{{ __('sms.ledger.all_fiscal_years') }}</option>
                    @foreach($fiscalYears as $fy)
                        <option value="{{ $fy->id }}">{{ $fy->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-emerald-200 p-5 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-emerald-700">{{ __('sms.ledger.total_revenue') }}</div>
                    <div class="mt-2 text-2xl font-extrabold font-mono text-emerald-800" dir="ltr">PKR {{ number_format($incomeData['totalRevenue'] ?? 0, 2) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-rose-200 p-5 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-rose-700">{{ __('sms.ledger.total_expenses') }}</div>
                    <div class="mt-2 text-2xl font-extrabold font-mono text-rose-800" dir="ltr">PKR {{ number_format($incomeData['totalExpenses'] ?? 0, 2) }}</div>
                </div>
                @php $net = (float) ($incomeData['netSurplus'] ?? 0); @endphp
                <div class="bg-white rounded-xl border {{ $net >= 0 ? 'border-indigo-200' : 'border-rose-300' }} p-5 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-600">{{ $net >= 0 ? __('sms.ledger.net_surplus') : __('sms.ledger.net_deficit') }}</div>
                    <div class="mt-2 text-2xl font-extrabold font-mono {{ $net >= 0 ? 'text-indigo-700' : 'text-rose-700' }}" dir="ltr">PKR {{ number_format($net, 2) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                    <div class="p-4 border-b border-slate-200 bg-emerald-50 font-bold text-sm text-emerald-900">{{ __('sms.ledger.revenue_accounts') }}</div>
                    <table class="w-full text-start text-xs text-slate-700">
                        <tbody class="divide-y divide-slate-100">
                            @forelse($incomeData['revenue'] ?? [] as $rev)
                                <tr>
                                    <td class="py-2.5 px-4 font-mono text-slate-500" dir="ltr">{{ $rev['code'] }}</td>
                                    <td class="py-2.5 px-4 font-semibold">{{ $rev['name'] }}</td>
                                    <td class="py-2.5 px-4 text-end font-mono font-bold" dir="ltr">PKR {{ number_format($rev['amount'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-slate-400">—</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                    <div class="p-4 border-b border-slate-200 bg-rose-50 font-bold text-sm text-rose-900">{{ __('sms.ledger.expense_accounts') }}</div>
                    <table class="w-full text-start text-xs text-slate-700">
                        <tbody class="divide-y divide-slate-100">
                            @forelse($incomeData['expenses'] ?? [] as $exp)
                                <tr>
                                    <td class="py-2.5 px-4 font-mono text-slate-500" dir="ltr">{{ $exp['code'] }}</td>
                                    <td class="py-2.5 px-4 font-semibold">{{ $exp['name'] }}</td>
                                    <td class="py-2.5 px-4 text-end font-mono font-bold" dir="ltr">PKR {{ number_format($exp['amount'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-slate-400">—</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if($activeTab === 'collections')
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.ledger.from_date') }}</label>
                        <input type="date" wire:model.live="collectionFrom" class="px-3 py-2 text-xs border border-slate-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.ledger.to_date') }}</label>
                        <input type="date" wire:model.live="collectionTo" class="px-3 py-2 text-xs border border-slate-300 rounded-lg">
                    </div>
                </div>
                <div class="text-end">
                    <div class="text-[11px] uppercase font-semibold text-slate-500">{{ __('sms.ledger.total_collected') }}</div>
                    <div class="text-2xl font-extrabold font-mono text-emerald-700" dir="ltr">PKR {{ number_format($collectionsData['totalCollected'] ?? 0, 2) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-2 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">{{ __('sms.ledger.by_method') }}</h3>
                    @forelse($collectionsData['byMethod'] ?? [] as $m => $stats)
                        <div class="flex items-center justify-between text-xs py-1">
                            <span class="uppercase font-semibold text-slate-700">{{ str_replace('_', ' ', $m) }} ({{ $stats['count'] }})</span>
                            <span class="font-mono font-bold text-slate-900" dir="ltr">PKR {{ number_format($stats['total'], 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-3">{{ __('sms.ledger.no_collections') }}</p>
                    @endforelse
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-2 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">{{ __('sms.ledger.by_cashier') }}</h3>
                    @forelse($collectionsData['byCashier'] ?? [] as $c => $stats)
                        <div class="flex items-center justify-between text-xs py-1">
                            <span class="font-semibold text-slate-700">{{ $c }} ({{ $stats['count'] }})</span>
                            <span class="font-mono font-bold text-slate-900" dir="ltr">PKR {{ number_format($stats['total'], 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-3">{{ __('sms.ledger.no_collections') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs text-slate-600">
                        <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 text-start">{{ __('sms.ledger.col_receipt') }}</th>
                                <th class="py-3 px-4 text-start">{{ __('sms.ledger.col_date') }}</th>
                                <th class="py-3 px-4 text-start">{{ __('sms.finance.col_student') }}</th>
                                <th class="py-3 px-4 text-start">{{ __('sms.finance.method') }}</th>
                                <th class="py-3 px-4 text-start">{{ __('sms.ledger.col_received_by') }}</th>
                                <th class="py-3 px-4 text-end">{{ __('sms.finance.col_amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($collectionsData['payments'] ?? [] as $p)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono font-bold text-indigo-700" dir="ltr">{{ $p->receipt_number }}</td>
                                    <td class="py-2.5 px-4 font-mono" dir="ltr">{{ $p->payment_date?->format('Y-m-d') }}</td>
                                    <td class="py-2.5 px-4 font-semibold text-slate-900">{{ $p->student?->full_name ?? '—' }}</td>
                                    <td class="py-2.5 px-4 uppercase">{{ str_replace('_', ' ', $p->payment_method) }}</td>
                                    <td class="py-2.5 px-4">{{ $p->receivedByUser?->name ?? 'System' }}</td>
                                    <td class="py-2.5 px-4 text-end font-mono font-bold" dir="ltr">PKR {{ number_format((float) $p->amount_tendered, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-slate-400">{{ __('sms.ledger.no_collections') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
