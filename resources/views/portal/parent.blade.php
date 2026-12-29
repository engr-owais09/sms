@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                {{ __('sms.portals.parent_title') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">{{ $tenant->name }}</p>
        </div>

        @if($children->count() > 1)
            <form method="GET" action="{{ route('portal.parent') }}" class="flex items-center gap-2">
                <select name="student_id" onchange="this.form.submit()" class="px-3 py-2 text-xs font-semibold border border-slate-300 rounded-lg">
                    @foreach($children as $child)
                        <option value="{{ $child->id }}" @selected($activeChild?->id === $child->id)>
                            {{ $child->full_name }} ({{ $child->admission_number }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if(session('status'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm">✓ {{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">✕ {{ $errors->first() }}</div>
    @endif

    @if($activeChild)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Child Summary -->
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                    <div class="font-bold text-lg text-slate-900">{{ $activeChild->full_name }}</div>
                    <div class="text-xs text-slate-500 font-mono mt-1">{{ $activeChild->admission_number }}</div>
                    <div class="grid grid-cols-3 gap-3 mt-4 text-center">
                        <div class="p-3 rounded-lg bg-emerald-50 text-emerald-800">
                            <div class="text-lg font-bold">{{ $attendanceSummary['present'] ?? 0 }}</div>
                            <div class="text-[11px] font-semibold">{{ __('sms.portals.present') }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-rose-50 text-rose-800">
                            <div class="text-lg font-bold">{{ $attendanceSummary['absent'] ?? 0 }}</div>
                            <div class="text-[11px] font-semibold">{{ __('sms.portals.absent') }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-amber-50 text-amber-800">
                            <div class="text-lg font-bold">{{ $attendanceSummary['leave'] ?? 0 }}</div>
                            <div class="text-[11px] font-semibold">{{ __('sms.portals.leave') }}</div>
                        </div>
                    </div>
                </div>

                <!-- Fee Vouchers -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                    <div class="px-5 py-3 border-b border-slate-200 font-bold text-sm text-slate-900">{{ __('sms.portals.fee_vouchers') }}</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs text-slate-600">
                            <thead class="bg-slate-50 border-b border-slate-200 font-semibold">
                                <tr>
                                    <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_invoice') }}</th>
                                    <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_period') }}</th>
                                    <th class="py-2.5 px-4 text-end">{{ __('sms.portals.col_total') }}</th>
                                    <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_status') }}</th>
                                    <th class="py-2.5 px-4 text-start">{{ __('sms.fee_proofs.col_verification') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($invoices as $inv)
                                    @php
                                        $latestProof = $inv->paymentProofs->sortByDesc('created_at')->first();
                                    @endphp
                                    <tr>
                                        <td class="py-2.5 px-4 font-mono font-bold text-indigo-700" dir="ltr">{{ $inv->invoice_number }}</td>
                                        <td class="py-2.5 px-4">{{ $inv->billing_period }}</td>
                                        <td class="py-2.5 px-4 text-end font-mono" dir="ltr">PKR {{ number_format((float) $inv->total_amount, 2) }}</td>
                                        <td class="py-2.5 px-4 uppercase font-bold">{{ $inv->status }}</td>
                                        <td class="py-2.5 px-4 text-[11px]">
                                            @if($latestProof)
                                                <span class="font-bold uppercase {{ $latestProof->status === 'approved' ? 'text-emerald-700' : ($latestProof->status === 'rejected' ? 'text-rose-700' : 'text-amber-700') }}">
                                                    {{ $latestProof->status }}
                                                </span>
                                                <span dir="ltr" class="font-mono text-slate-500 ms-1">({{ $latestProof->transaction_reference }})</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-slate-400">{{ __('sms.portals.no_vouchers') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                @php
                    $unpaidChildInvoices = $invoices->whereIn('status', ['unpaid', 'partially_paid']);
                @endphp
                @if($unpaidChildInvoices->isNotEmpty())
                    <div class="bg-white rounded-xl border border-indigo-200 p-5 shadow-sm space-y-3">
                        <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">{{ __('sms.fee_proofs.parent_upload_heading') }}</h2>
                        <form method="POST" action="{{ route('portal.parent.fee-proof') }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $activeChild->id }}">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">{{ __('sms.fee_proofs.label_voucher') }}</label>
                                <select name="fee_invoice_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                                    @foreach($unpaidChildInvoices as $ui)
                                        <option value="{{ $ui->id }}">{{ $ui->invoice_number }} — PKR {{ number_format($ui->balance, 2) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <select name="payment_method" required class="px-3 py-2 text-xs border border-slate-300 rounded-lg">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="jazzcash">JazzCash</option>
                                    <option value="easypaisa">Easypaisa</option>
                                    <option value="1bill">1Link 1Bill</option>
                                </select>
                                <input type="number" step="0.01" min="1" name="amount_pkr" required value="{{ $unpaidChildInvoices->first()->balance }}" placeholder="Amount PKR" dir="ltr" class="px-3 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                            </div>
                            <input type="text" name="transaction_reference" required placeholder="Transaction / Slip Ref #" dir="ltr" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-mono">
                            <input type="file" name="proof_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[11px] text-slate-600">
                            <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg">
                                {{ __('sms.fee_proofs.btn_parent_submit') }}
                            </button>
                        </form>
                    </div>
                @endif

                <!-- Leave Request Form -->
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Apply for Student Leave</h2>
                    <form method="POST" action="{{ route('portal.parent.leave') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $activeChild->id }}">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" name="from_date" required class="px-3 py-2 text-xs border border-slate-300 rounded-lg">
                            <input type="date" name="to_date" required class="px-3 py-2 text-xs border border-slate-300 rounded-lg">
                        </div>
                        <input type="text" name="reason" required placeholder="Reason for leave" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg">
                            Submit Leave Application
                        </button>
                    </form>
                </div>

                <!-- Notices -->
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Campus Notices</h2>
                    @forelse($notices as $notice)
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 space-y-1">
                            <div class="text-xs font-bold text-slate-900">
                                {{ ($currentLocale ?? 'en') === 'ur' && $notice->title_ur ? $notice->title_ur : $notice->title }}
                            </div>
                            <p class="text-xs text-slate-600">
                                {{ ($currentLocale ?? 'en') === 'ur' && $notice->body_ur ? $notice->body_ur : $notice->body }}
                            </p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No announcements.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            No linked student records found for this guardian account.
        </div>
    @endif
</div>
@endsection
