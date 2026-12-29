<?php

namespace App\Modules\SuperAdmin\Services;

use App\Core\Tenancy\PostgresTenantContext;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Student\Models\Student;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Models\TenantMonthlyUsageSnapshot;
use App\Modules\SuperAdmin\Models\TenantSubscription;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class UsageMeteringService
{
    /**
     * Strictly progressive (graduated) default student rent slabs (PKR/student/month).
     * Students 1-200 always pay 40; only students 201-500 pay 30; 501-1000 pay 25; 1001+ pay 20.
     *
     * @var array<int, array{from: int, to: int|null, rate_pkr: float}>
     */
    public const DEFAULT_STUDENT_SLABS = [
        ['from' => 1, 'to' => 200, 'rate_pkr' => 40.00],
        ['from' => 201, 'to' => 500, 'rate_pkr' => 30.00],
        ['from' => 501, 'to' => 1000, 'rate_pkr' => 25.00],
        ['from' => 1001, 'to' => null, 'rate_pkr' => 20.00],
    ];

    /**
     * Build a normalized 4-tier progressive slab array from individual rate values.
     *
     * @return array<int, array{from: int, to: int|null, rate_pkr: float}>
     */
    public static function buildDefaultSlabs(
        float $slab1Rate = 40.00,
        float $slab2Rate = 30.00,
        float $slab3Rate = 25.00,
        float $slab4Rate = 20.00
    ): array {
        return [
            ['from' => 1, 'to' => 200, 'rate_pkr' => round(max(0, $slab1Rate), 2)],
            ['from' => 201, 'to' => 500, 'rate_pkr' => round(max(0, $slab2Rate), 2)],
            ['from' => 501, 'to' => 1000, 'rate_pkr' => round(max(0, $slab3Rate), 2)],
            ['from' => 1001, 'to' => null, 'rate_pkr' => round(max(0, $slab4Rate), 2)],
        ];
    }

    /**
     * Normalize and validate a slabs configuration array, sorted ascending by `from`.
     *
     * @param array<int, array<string, mixed>>|null $slabs
     * @return array<int, array{from: int, to: int|null, rate_pkr: float}>
     */
    public function normalizeSlabs(?array $slabs): array
    {
        if (empty($slabs)) {
            return [];
        }

        $normalized = [];
        foreach ($slabs as $slab) {
            if (!is_array($slab) || !isset($slab['from']) || !array_key_exists('rate_pkr', $slab)) {
                continue;
            }
            $from = max(1, (int) $slab['from']);
            $to = (isset($slab['to']) && $slab['to'] !== null && $slab['to'] !== '')
                ? max($from, (int) $slab['to'])
                : null;
            $rate = round(max(0, (float) $slab['rate_pkr']), 2);

            $normalized[] = [
                'from' => $from,
                'to' => $to,
                'rate_pkr' => $rate,
            ];
        }

        usort($normalized, fn (array $a, array $b) => $a['from'] <=> $b['from']);

        return $normalized;
    }

    /**
     * Calculate progressive (graduated) monthly student rent.
     * Guaranteed strictly monotonic: adding a student never reduces the bill.
     *
     * @param array<int, array<string, mixed>>|null $slabs
     * @return array{
     *     billable_students: int,
     *     total_pkr: float,
     *     effective_avg_rate_pkr: float,
     *     lines: array<int, array{from: int, to: int|null, rate_pkr: float, students: int, amount_pkr: float}>
     * }
     */
    public function calculateProgressiveStudentRent(
        int $billableStudents,
        ?array $slabs = null,
        float $fallbackFlatRate = 0.00
    ): array {
        $count = max(0, $billableStudents);
        if ($count === 0) {
            return [
                'billable_students' => 0,
                'total_pkr' => 0.00,
                'effective_avg_rate_pkr' => 0.00,
                'lines' => [],
            ];
        }

        $normalized = $this->normalizeSlabs($slabs);
        if (empty($normalized)) {
            if ($fallbackFlatRate > 0) {
                $rate = round($fallbackFlatRate, 2);
                $total = round($count * $rate, 2);

                return [
                    'billable_students' => $count,
                    'total_pkr' => $total,
                    'effective_avg_rate_pkr' => $rate,
                    'lines' => [[
                        'from' => 1,
                        'to' => null,
                        'rate_pkr' => $rate,
                        'students' => $count,
                        'amount_pkr' => $total,
                    ]],
                ];
            }

            $normalized = self::DEFAULT_STUDENT_SLABS;
        }

        $total = 0.00;
        $lines = [];

        foreach ($normalized as $slab) {
            if ($count < $slab['from']) {
                continue;
            }

            $upper = $slab['to'] === null ? $count : min($count, $slab['to']);
            $qty = max(0, $upper - $slab['from'] + 1);
            if ($qty === 0) {
                continue;
            }

            $lineAmount = round($qty * $slab['rate_pkr'], 2);
            $total = round($total + $lineAmount, 2);

            $lines[] = [
                'from' => $slab['from'],
                'to' => $slab['to'],
                'rate_pkr' => $slab['rate_pkr'],
                'students' => $qty,
                'amount_pkr' => $lineAmount,
            ];
        }

        return [
            'billable_students' => $count,
            'total_pkr' => $total,
            'effective_avg_rate_pkr' => round($total / $count, 2),
            'lines' => $lines,
        ];
    }

    /**
     * Calculate Option 2A extra campus monthly add-on charge.
     *
     * @return array{active_campuses: int, included_campuses: int, extra_campuses: int, rate_pkr: float, total_pkr: float}
     */
    public function calculateCampusAddon(
        int $activeCampuses,
        int $includedCampuses = 1,
        float $extraCampusRatePkr = 0.00
    ): array {
        $active = max(0, $activeCampuses);
        $included = max(1, $includedCampuses);
        $rate = round(max(0, $extraCampusRatePkr), 2);
        $extra = max(0, $active - $included);
        $total = round($extra * $rate, 2);

        return [
            'active_campuses' => $active,
            'included_campuses' => $included,
            'extra_campuses' => $extra,
            'rate_pkr' => $rate,
            'total_pkr' => $total,
        ];
    }

    /**
     * Record / update the high-water mark usage snapshot for a tenant and billing month.
     * Never decreases peak_active_students or peak_active_campuses within the same month.
     */
    public function recordSnapshot(string $tenantId, ?CarbonInterface $forDate = null): TenantMonthlyUsageSnapshot
    {
        $targetDate = $forDate ? Carbon::instance($forDate) : now();
        $billingMonth = $targetDate->format('Y-m');

        $previousContext = PostgresTenantContext::get();
        $switchedContext = $previousContext !== $tenantId;
        if ($switchedContext) {
            PostgresTenantContext::set($tenantId);
        }

        try {
            $activeStudents = Student::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->count();

            $activeCampuses = Branch::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->count();

            $snapshot = TenantMonthlyUsageSnapshot::query()
                ->where('tenant_id', $tenantId)
                ->where('billing_month', $billingMonth)
                ->first();

            if ($snapshot) {
                $snapshot->peak_active_students = max((int) $snapshot->peak_active_students, $activeStudents);
                $snapshot->peak_active_campuses = max((int) $snapshot->peak_active_campuses, $activeCampuses);
                $snapshot->last_recorded_students = $activeStudents;
                $snapshot->last_recorded_campuses = $activeCampuses;
                $snapshot->recorded_at = now();
                $snapshot->save();

                return $snapshot;
            }

            return TenantMonthlyUsageSnapshot::create([
                'tenant_id' => $tenantId,
                'billing_month' => $billingMonth,
                'peak_active_students' => $activeStudents,
                'peak_active_campuses' => $activeCampuses,
                'last_recorded_students' => $activeStudents,
                'last_recorded_campuses' => $activeCampuses,
                'recorded_at' => now(),
            ]);
        } finally {
            if ($switchedContext && $previousContext !== null) {
                PostgresTenantContext::set($previousContext);
            }
        }
    }

    /**
     * Resolve current vs peak monthly billable counts for a tenant and YYYY-MM month.
     *
     * @return array{
     *     billing_month: string,
     *     current_students: int,
     *     peak_students: int,
     *     billable_students: int,
     *     current_campuses: int,
     *     peak_campuses: int,
     *     billable_campuses: int
     * }
     */
    public function resolveMonthlyBillableCounts(string $tenantId, string $billingMonth): array
    {
        $previousContext = PostgresTenantContext::get();
        $switchedContext = $previousContext !== $tenantId;
        if ($switchedContext) {
            PostgresTenantContext::set($tenantId);
        }

        try {
            $currentStudents = Student::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->count();

            $currentCampuses = Branch::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->count();

            $snapshot = TenantMonthlyUsageSnapshot::query()
                ->where('tenant_id', $tenantId)
                ->where('billing_month', $billingMonth)
                ->first();

            $peakStudents = max($currentStudents, (int) ($snapshot?->peak_active_students ?? 0));
            $peakCampuses = max($currentCampuses, (int) ($snapshot?->peak_active_campuses ?? 0));

            return [
                'billing_month' => $billingMonth,
                'current_students' => $currentStudents,
                'peak_students' => $peakStudents,
                'billable_students' => $peakStudents,
                'current_campuses' => $currentCampuses,
                'peak_campuses' => $peakCampuses,
                'billable_campuses' => $peakCampuses,
            ];
        } finally {
            if ($switchedContext && $previousContext !== null) {
                PostgresTenantContext::set($previousContext);
            }
        }
    }

    /**
     * Build a complete live estimate for the tenant's current month usage invoice.
     *
     * @return array{
     *     billing_month: string,
     *     counts: array{billing_month: string, current_students: int, peak_students: int, billable_students: int, current_campuses: int, peak_campuses: int, billable_campuses: int},
     *     student_slabs: array{billable_students: int, total_pkr: float, effective_avg_rate_pkr: float, lines: array<int, array{from: int, to: int|null, rate_pkr: float, students: int, amount_pkr: float}>},
     *     campus_addon: array{active_campuses: int, included_campuses: int, extra_campuses: int, rate_pkr: float, total_pkr: float},
     *     estimated_total_pkr: float
     * }
     */
    public function estimateCurrentMonthUsage(
        Tenant $tenant,
        SubscriptionPlan $plan,
        ?CarbonInterface $forDate = null
    ): array {
        $targetDate = $forDate ? Carbon::instance($forDate) : now();
        $billingMonth = $targetDate->format('Y-m');

        $counts = $this->resolveMonthlyBillableCounts($tenant->id, $billingMonth);
        $studentSlabs = $this->calculateProgressiveStudentRent(
            $counts['billable_students'],
            $plan->resolvedStudentSlabs(),
            (float) $plan->per_student_rate_pkr
        );
        $campusAddon = $this->calculateCampusAddon(
            $counts['billable_campuses'],
            (int) $plan->included_campuses,
            (float) $plan->extra_campus_rate_pkr
        );

        return [
            'billing_month' => $billingMonth,
            'counts' => $counts,
            'student_slabs' => $studentSlabs,
            'campus_addon' => $campusAddon,
            'estimated_total_pkr' => round($studentSlabs['total_pkr'] + $campusAddon['total_pkr'], 2),
        ];
    }

    /**
     * Sync peak monthly snapshots for all active and past-due subscribed tenants.
     */
    public function syncAllActiveTenantSnapshots(?CarbonInterface $forDate = null): int
    {
        $tenantIds = TenantSubscription::withoutGlobalScopes()
            ->whereIn('status', ['active', 'past_due'])
            ->pluck('tenant_id')
            ->unique()
            ->values();

        $synced = 0;
        foreach ($tenantIds as $tenantId) {
            $this->recordSnapshot((string) $tenantId, $forDate);
            $synced++;
        }

        return $synced;
    }
}
