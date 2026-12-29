<?php

namespace App\Modules\Finance\Livewire;

use App\Core\Tenancy\TenantContext;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\FeeInvoice;
use App\Modules\Finance\Models\FeePayment;
use App\Modules\Finance\Models\FiscalYear;
use App\Modules\Finance\Models\JournalEntryLine;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GeneralLedgerExplorer extends Component
{
    public string $activeTab = 'trial_balance'; // 'trial_balance' | 'income_statement' | 'collections' | 'defaulters'
    public ?string $selectedFiscalYearId = null;
    public string $search = '';
    public string $agingBucket = 'all'; // 'all', 'current', '30_60', '60_90', '90_plus'
    public string $collectionFrom = '';
    public string $collectionTo = '';

    public function mount(): void
    {
        $this->collectionFrom = now()->startOfMonth()->toDateString();
        $this->collectionTo = now()->toDateString();

        $tenant = app(TenantContext::class)->getTenant();
        if ($tenant) {
            $fy = FiscalYear::where('tenant_id', $tenant->id)->where('status', 'open')->first();
            if ($fy) {
                $this->selectedFiscalYearId = $fy->id;
            }
        }
    }

    public function getTrialBalanceData(): array
    {
        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            return ['accounts' => [], 'totalDebits' => 0.0, 'totalCredits' => 0.0, 'isBalanced' => true];
        }

        $selectedFy = $this->selectedFiscalYearId
            ? FiscalYear::find($this->selectedFiscalYearId)
            : null;

        $query = ChartOfAccount::where('tenant_id', $tenant->id)
            ->when($this->search, function ($q) {
                $q->where('account_code', 'ILIKE', "%{$this->search}%")
                  ->orWhere('account_name', 'ILIKE', "%{$this->search}%");
            })
            ->orderBy('account_code', 'asc');

        $accounts = $query->get();

        $rows = [];
        $grandDebits = 0.00;
        $grandCredits = 0.00;

        foreach ($accounts as $acc) {
            $lineSums = JournalEntryLine::join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
                ->where('journal_entry_lines.account_id', $acc->id)
                ->where('journal_entries.status', 'posted')
                ->when($selectedFy, function ($q) use ($selectedFy) {
                    $q->whereBetween('journal_entries.entry_date', [$selectedFy->start_date, $selectedFy->end_date]);
                })
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN journal_entry_lines.entry_type = 'debit' THEN journal_entry_lines.amount ELSE 0 END), 0) as total_debit,
                    COALESCE(SUM(CASE WHEN journal_entry_lines.entry_type = 'credit' THEN journal_entry_lines.amount ELSE 0 END), 0) as total_credit
                ")
                ->first();

            $debit = round((float) ($lineSums->total_debit ?? 0), 2);
            $credit = round((float) ($lineSums->total_credit ?? 0), 2);

            $grandDebits += $debit;
            $grandCredits += $credit;

            $normalBalance = in_array($acc->account_type, ['asset', 'expense']) ? 'debit' : 'credit';

            $rows[] = [
                'id' => $acc->id,
                'code' => $acc->account_code,
                'name' => $acc->account_name,
                'type' => $acc->account_type,
                'normal_balance' => $normalBalance,
                'debit' => $debit,
                'credit' => $credit,
                'net_balance' => round($debit - $credit, 2),
            ];
        }

        $grandDebits = round($grandDebits, 2);
        $grandCredits = round($grandCredits, 2);

        return [
            'accounts' => $rows,
            'totalDebits' => $grandDebits,
            'totalCredits' => $grandCredits,
            'isBalanced' => abs($grandDebits - $grandCredits) < 0.01,
        ];
    }

    public function getDefaultersData(): array
    {
        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            return ['records' => [], 'summary' => ['current' => 0.0, '30_60' => 0.0, '60_90' => 0.0, '90_plus' => 0.0, 'total' => 0.0]];
        }

        $query = FeeInvoice::with('student')
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', ['unpaid', 'partially_paid', 'issued'])
            ->orderBy('due_date', 'asc');

        $invoices = $query->get();

        $summary = [
            'current' => 0.00,
            '30_60' => 0.00,
            '60_90' => 0.00,
            '90_plus' => 0.00,
            'total' => 0.00,
        ];

        $records = [];
        $now = now();

        foreach ($invoices as $inv) {
            $balance = round((float) $inv->total_amount - (float) $inv->paid_amount, 2);
            if ($balance <= 0) {
                continue;
            }

            $daysOverdue = max(0, $now->diffInDays($inv->due_date, false) * -1);

            $bucket = 'current';
            if ($daysOverdue > 90) {
                $bucket = '90_plus';
                $summary['90_plus'] += $balance;
            } elseif ($daysOverdue > 60) {
                $bucket = '60_90';
                $summary['60_90'] += $balance;
            } elseif ($daysOverdue > 30) {
                $bucket = '30_60';
                $summary['30_60'] += $balance;
            } else {
                $summary['current'] += $balance;
            }

            $summary['total'] += $balance;

            if ($this->agingBucket !== 'all' && $this->agingBucket !== $bucket) {
                continue;
            }

            if ($this->search) {
                $searchLower = strtolower($this->search);
                $studentName = strtolower(($inv->student->first_name ?? '') . ' ' . ($inv->student->last_name ?? ''));
                $adm = strtolower($inv->student->admission_number ?? '');
                $invNum = strtolower($inv->invoice_number);

                if (!str_contains($studentName, $searchLower) && !str_contains($adm, $searchLower) && !str_contains($invNum, $searchLower)) {
                    continue;
                }
            }

            $records[] = [
                'id' => $inv->id,
                'student_id' => $inv->student_id,
                'invoice_number' => $inv->invoice_number,
                'student_name' => ($inv->student->first_name ?? '') . ' ' . ($inv->student->last_name ?? ''),
                'admission_number' => $inv->student->admission_number ?? '—',
                'due_date' => $inv->due_date->format('Y-m-d'),
                'days_overdue' => (int) $daysOverdue,
                'bucket' => $bucket,
                'total_amount' => (float) $inv->total_amount,
                'balance' => $balance,
            ];
        }

        return [
            'records' => $records,
            'summary' => $summary,
        ];
    }

    public function exportTrialBalanceCsv(): StreamedResponse
    {
        $data = $this->getTrialBalanceData();
        $filename = 'Trial_Balance_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Account Code', 'Account Name', 'Type', 'Normal Balance', 'Debit (PKR)', 'Credit (PKR)', 'Net Balance (PKR)']);

            foreach ($data['accounts'] as $acc) {
                fputcsv($handle, [
                    $acc['code'],
                    $acc['name'],
                    ucfirst($acc['type']),
                    ucfirst($acc['normal_balance']),
                    number_format($acc['debit'], 2, '.', ''),
                    number_format($acc['credit'], 2, '.', ''),
                    number_format($acc['net_balance'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, ['TOTALS', '', '', '', number_format($data['totalDebits'], 2, '.', ''), number_format($data['totalCredits'], 2, '.', ''), 'Balanced: ' . ($data['isBalanced'] ? 'YES' : 'NO')]);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportDefaultersCsv(): StreamedResponse
    {
        $data = $this->getDefaultersData();
        $filename = 'Defaulters_Aging_Report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Invoice #', 'Admission #', 'Student Name', 'Due Date', 'Days Overdue', 'Aging Bucket', 'Total Amount (PKR)', 'Outstanding Balance (PKR)']);

            foreach ($data['records'] as $r) {
                fputcsv($handle, [
                    $r['invoice_number'],
                    $r['admission_number'],
                    $r['student_name'],
                    $r['due_date'],
                    $r['days_overdue'],
                    strtoupper($r['bucket']),
                    number_format($r['total_amount'], 2, '.', ''),
                    number_format($r['balance'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, ['GRAND TOTAL', '', '', '', '', '', '', number_format($data['summary']['total'], 2, '.', '')]);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function getIncomeStatementData(): array
    {
        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            return ['revenue' => [], 'expenses' => [], 'totalRevenue' => 0.0, 'totalExpenses' => 0.0, 'netSurplus' => 0.0];
        }

        $selectedFy = $this->selectedFiscalYearId
            ? FiscalYear::find($this->selectedFiscalYearId)
            : null;

        $accounts = ChartOfAccount::where('tenant_id', $tenant->id)
            ->whereIn('account_type', ['revenue', 'expense'])
            ->orderBy('account_code')
            ->get();

        $revenue = [];
        $expenses = [];
        $totalRevenue = 0.00;
        $totalExpenses = 0.00;

        foreach ($accounts as $acc) {
            $sums = JournalEntryLine::join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
                ->where('journal_entry_lines.account_id', $acc->id)
                ->where('journal_entries.status', 'posted')
                ->when($selectedFy, fn ($q) => $q->whereBetween('journal_entries.entry_date', [$selectedFy->start_date, $selectedFy->end_date]))
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN journal_entry_lines.entry_type = 'debit' THEN journal_entry_lines.amount ELSE 0 END), 0) as total_debit,
                    COALESCE(SUM(CASE WHEN journal_entry_lines.entry_type = 'credit' THEN journal_entry_lines.amount ELSE 0 END), 0) as total_credit
                ")
                ->first();

            $debit = round((float) ($sums->total_debit ?? 0), 2);
            $credit = round((float) ($sums->total_credit ?? 0), 2);

            if ($acc->account_type === 'revenue') {
                $amount = round($credit - $debit, 2);
                $totalRevenue += $amount;
                $revenue[] = ['code' => $acc->account_code, 'name' => $acc->account_name, 'amount' => $amount];
            } else {
                $amount = round($debit - $credit, 2);
                $totalExpenses += $amount;
                $expenses[] = ['code' => $acc->account_code, 'name' => $acc->account_name, 'amount' => $amount];
            }
        }

        $totalRevenue = round($totalRevenue, 2);
        $totalExpenses = round($totalExpenses, 2);

        return [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'totalRevenue' => $totalRevenue,
            'totalExpenses' => $totalExpenses,
            'netSurplus' => round($totalRevenue - $totalExpenses, 2),
        ];
    }

    public function getCollectionsData(): array
    {
        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            return ['payments' => collect(), 'totalCollected' => 0.0, 'byMethod' => [], 'byCashier' => []];
        }

        $from = $this->collectionFrom ?: now()->startOfMonth()->toDateString();
        $to = $this->collectionTo ?: now()->toDateString();

        $payments = FeePayment::with(['student', 'receivedByUser'])
            ->where('tenant_id', $tenant->id)
            ->whereBetween('payment_date', [$from, $to])
            ->whereIn('status', ['posted', 'partially_refunded'])
            ->orderByDesc('payment_date')
            ->orderByDesc('created_at')
            ->get();

        $byMethod = [];
        $byCashier = [];
        $total = 0.00;

        foreach ($payments as $p) {
            $amt = round((float) $p->amount_tendered, 2);
            $total += $amt;

            $method = (string) ($p->payment_method ?: 'other');
            $byMethod[$method] = ($byMethod[$method] ?? ['count' => 0, 'total' => 0.0]);
            $byMethod[$method]['count']++;
            $byMethod[$method]['total'] = round($byMethod[$method]['total'] + $amt, 2);

            $cashierName = $p->receivedByUser?->name ?? 'System';
            $byCashier[$cashierName] = ($byCashier[$cashierName] ?? ['count' => 0, 'total' => 0.0]);
            $byCashier[$cashierName]['count']++;
            $byCashier[$cashierName]['total'] = round($byCashier[$cashierName]['total'] + $amt, 2);
        }

        return [
            'payments' => $payments,
            'totalCollected' => round($total, 2),
            'byMethod' => $byMethod,
            'byCashier' => $byCashier,
        ];
    }

    public function exportIncomeStatementCsv(): StreamedResponse
    {
        $data = $this->getIncomeStatementData();
        $filename = 'Income_Statement_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Section', 'Account Code', 'Account Name', 'Amount (PKR)']);
            foreach ($data['revenue'] as $r) {
                fputcsv($handle, ['Revenue', $r['code'], $r['name'], number_format($r['amount'], 2, '.', '')]);
            }
            fputcsv($handle, ['TOTAL REVENUE', '', '', number_format($data['totalRevenue'], 2, '.', '')]);
            foreach ($data['expenses'] as $e) {
                fputcsv($handle, ['Expense', $e['code'], $e['name'], number_format($e['amount'], 2, '.', '')]);
            }
            fputcsv($handle, ['TOTAL EXPENSES', '', '', number_format($data['totalExpenses'], 2, '.', '')]);
            fputcsv($handle, ['NET SURPLUS / DEFICIT', '', '', number_format($data['netSurplus'], 2, '.', '')]);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportCollectionsCsv(): StreamedResponse
    {
        $data = $this->getCollectionsData();
        $filename = 'Fee_Collections_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Receipt #', 'Date', 'Student', 'Admission #', 'Method', 'Received By', 'Reference', 'Amount (PKR)']);
            foreach ($data['payments'] as $p) {
                fputcsv($handle, [
                    $p->receipt_number,
                    $p->payment_date?->format('Y-m-d'),
                    $p->student?->full_name ?? '',
                    $p->student?->admission_number ?? '',
                    strtoupper($p->payment_method),
                    $p->receivedByUser?->name ?? 'System',
                    $p->instrument_reference ?? '',
                    number_format((float) $p->amount_tendered, 2, '.', ''),
                ]);
            }
            fputcsv($handle, ['TOTAL COLLECTED', '', '', '', '', '', '', number_format($data['totalCollected'], 2, '.', '')]);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function render()
    {
        $tenant = app(TenantContext::class)->getTenant();
        $fiscalYears = FiscalYear::where('tenant_id', $tenant ? $tenant->id : null)->get();

        $tbData = $this->activeTab === 'trial_balance' ? $this->getTrialBalanceData() : [];
        $incomeData = $this->activeTab === 'income_statement' ? $this->getIncomeStatementData() : [];
        $collectionsData = $this->activeTab === 'collections' ? $this->getCollectionsData() : [];
        $defaultersData = $this->activeTab === 'defaulters' ? $this->getDefaultersData() : [];

        return view('livewire.finance.general-ledger-explorer', [
            'tenant' => $tenant,
            'fiscalYears' => $fiscalYears,
            'tbData' => $tbData,
            'incomeData' => $incomeData,
            'collectionsData' => $collectionsData,
            'defaultersData' => $defaultersData,
            'isRtl' => app()->getLocale() === 'ur',
        ]);
    }
}
