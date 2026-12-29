<?php

namespace App\Modules\Institute\Services;

use App\Modules\Attendance\Models\SchoolAttendanceRecord;
use App\Modules\Finance\Models\FeeInvoice;
use App\Modules\Finance\Models\FeePayment;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Student\Models\Student;

class TenantDashboardMetricsService
{
    public function forTenant(Tenant $tenant): array
    {
        $activeStudents = Student::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->count();

        $campusCount = Branch::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->count();

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $collectedThisMonth = round((float) FeePayment::where('tenant_id', $tenant->id)
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->whereIn('status', ['posted', 'partially_refunded'])
            ->sum('amount_tendered'), 2);

        $pendingReceivables = round((float) FeeInvoice::where('tenant_id', $tenant->id)
            ->whereIn('status', ['unpaid', 'partially_paid', 'issued'])
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as pending_total')
            ->value('pending_total'), 2);

        $today = now()->toDateString();
        $attCounts = SchoolAttendanceRecord::query()
            ->join('school_attendance_sessions', 'school_attendance_records.school_attendance_session_id', '=', 'school_attendance_sessions.id')
            ->where('school_attendance_records.tenant_id', $tenant->id)
            ->whereDate('school_attendance_sessions.attendance_date', $today)
            ->selectRaw('school_attendance_records.status, COUNT(*) as cnt')
            ->groupBy('school_attendance_records.status')
            ->pluck('cnt', 'status')
            ->all();

        $todayAttendance = [
            'present' => (int) ($attCounts['present'] ?? 0),
            'absent' => (int) ($attCounts['absent'] ?? 0),
            'late' => (int) ($attCounts['late'] ?? 0),
            'leave' => (int) ($attCounts['leave'] ?? 0),
        ];

        $labels = [];
        $billedSeries = [];
        $collectedSeries = [];

        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $start = $m->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();
            $labels[] = $m->format('M Y');

            $billedSeries[] = round((float) FeeInvoice::where('tenant_id', $tenant->id)
                ->whereBetween('issue_date', [$start, $end])
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount'), 2);

            $collectedSeries[] = round((float) FeePayment::where('tenant_id', $tenant->id)
                ->whereBetween('payment_date', [$start, $end])
                ->whereIn('status', ['posted', 'partially_refunded'])
                ->sum('amount_tendered'), 2);
        }

        return [
            'activeStudents' => $activeStudents,
            'campusCount' => $campusCount,
            'collectedThisMonth' => $collectedThisMonth,
            'pendingReceivables' => max(0.0, $pendingReceivables),
            'todayAttendance' => $todayAttendance,
            'todayAttendanceTotal' => array_sum($todayAttendance),
            'monthlyFinanceChart' => [
                'data' => [
                    'labels' => $labels,
                    'datasets' => [
                        [
                            'label' => __('sms.dashboard.chart_billed'),
                            'data' => $billedSeries,
                            'backgroundColor' => 'rgba(99, 102, 241, 0.25)',
                            'borderColor' => '#6366f1',
                            'borderWidth' => 2,
                            'borderRadius' => 6,
                        ],
                        [
                            'label' => __('sms.dashboard.chart_collected'),
                            'data' => $collectedSeries,
                            'backgroundColor' => '#10b981',
                            'borderColor' => '#059669',
                            'borderWidth' => 1,
                            'borderRadius' => 6,
                        ],
                    ],
                ],
            ],
            'attendanceChart' => [
                'data' => [
                    'labels' => [
                        __('sms.portals.present'),
                        __('sms.portals.absent'),
                        __('sms.dashboard.status_late'),
                        __('sms.portals.leave'),
                    ],
                    'datasets' => [
                        [
                            'data' => [
                                $todayAttendance['present'],
                                $todayAttendance['absent'],
                                $todayAttendance['late'],
                                $todayAttendance['leave'],
                            ],
                            'backgroundColor' => ['#10b981', '#ef4444', '#f59e0b', '#6366f1'],
                            'borderWidth' => 0,
                        ],
                    ],
                ],
            ],
        ];
    }
}
