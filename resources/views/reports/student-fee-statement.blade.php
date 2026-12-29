<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ur' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>Fee Statement — {{ $student->admission_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; font-size: 12px; margin: 0; padding: 16px; background: #fff; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #1e293b; padding-bottom: 12px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: 700; margin: 0; }
        .subtitle { font-size: 11px; color: #475569; margin-top: 3px; }
        .meta { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px 12px; border-radius: 6px; margin-bottom: 16px; font-size: 11px; }
        .kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
        .kpi { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; }
        .kpi-label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .kpi-val { font-size: 16px; font-weight: 700; font-family: monospace; margin-top: 4px; }
        h2 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.04em; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin: 16px 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 11px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-weight: 700; text-transform: uppercase; font-size: 10px; }
        .num { text-align: right; font-family: monospace; }
        .footer { margin-top: 20px; border-top: 1px solid #cbd5e1; padding-top: 8px; font-size: 10px; color: #64748b; text-align: center; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right;margin-bottom:10px;">
        <button onclick="window.print()" style="padding:6px 12px;cursor:pointer;">Print Statement</button>
    </div>

    <div class="header">
        <div>
            <h1 class="title">{{ $tenant?->name }}</h1>
            <div class="subtitle">{{ $branch?->name }} {{ $branch?->city ? '— ' . $branch->city : '' }}</div>
            @if(!empty($tenant?->settings['contact_phone']))
                <div class="subtitle" dir="ltr">{{ $tenant->settings['contact_phone'] }}</div>
            @endif
        </div>
        <div style="text-align:right;">
            <div style="font-size:14px;font-weight:700;text-transform:uppercase;">Student Fee Statement</div>
            <div class="subtitle">Generated: {{ now()->format('Y-m-d H:i') }}</div>
        </div>
    </div>

    <div class="meta">
        <div><strong>Student:</strong> {{ $student->full_name }}</div>
        <div><strong>Admission #:</strong> <span dir="ltr">{{ $student->admission_number }}</span></div>
        <div><strong>Guardian:</strong> {{ $student->guardians->first()?->full_name ?? '—' }}</div>
        <div><strong>Status:</strong> {{ ucfirst($student->status) }}</div>
    </div>

    <div class="kpis">
        <div class="kpi">
            <div class="kpi-label">Total Billed</div>
            <div class="kpi-val" dir="ltr">PKR {{ number_format($totalBilled, 2) }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Total Paid</div>
            <div class="kpi-val" dir="ltr" style="color:#047857;">PKR {{ number_format($totalPaid, 2) }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Outstanding Balance</div>
            <div class="kpi-val" dir="ltr" style="color:#b91c1c;">PKR {{ number_format($outstandingBalance, 2) }}</div>
        </div>
    </div>

    <h2>Fee Vouchers (Invoices)</h2>
    <table>
        <thead>
            <tr>
                <th>Invoice #</th>
                <th>Period</th>
                <th>Due Date</th>
                <th>Status</th>
                <th class="num">Total (PKR)</th>
                <th class="num">Paid (PKR)</th>
                <th class="num">Balance (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoices as $inv)
                <tr>
                    <td dir="ltr">{{ $inv->invoice_number }}</td>
                    <td>{{ $inv->billing_period }}</td>
                    <td dir="ltr">{{ $inv->due_date?->format('Y-m-d') }}</td>
                    <td style="text-transform:uppercase;">{{ $inv->status }}</td>
                    <td class="num">{{ number_format((float) $inv->total_amount, 2) }}</td>
                    <td class="num">{{ number_format((float) $inv->paid_amount, 2) }}</td>
                    <td class="num">{{ number_format($inv->balance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;color:#94a3b8;">No fee vouchers issued.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Payment Receipts History</h2>
    <table>
        <thead>
            <tr>
                <th>Receipt #</th>
                <th>Date</th>
                <th>Method</th>
                <th>Reference</th>
                <th>Received By</th>
                <th class="num">Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $p)
                <tr>
                    <td dir="ltr">{{ $p->receipt_number }}</td>
                    <td dir="ltr">{{ $p->payment_date?->format('Y-m-d') }}</td>
                    <td style="text-transform:uppercase;">{{ str_replace('_', ' ', $p->payment_method) }}</td>
                    <td dir="ltr">{{ $p->instrument_reference ?? '—' }}</td>
                    <td>{{ $p->receivedByUser?->name ?? 'System' }}</td>
                    <td class="num">{{ number_format((float) $p->amount_tendered, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;color:#94a3b8;">No payments recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ $tenant?->settings['voucher_footer_note'] ?? 'This is a computer-generated fee statement. No signature is required.' }}
    </div>
</body>
</html>
