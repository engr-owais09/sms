<?php

namespace App\Modules\SuperAdmin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Student\Models\Student;
use App\Modules\SuperAdmin\Models\PlatformAuditLog;
use App\Modules\SuperAdmin\Models\SubscriptionPayment;
use App\Modules\SuperAdmin\Models\SubscriptionPaymentSubmission;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Models\TenantSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperAdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $planFilter = trim((string) $request->query('plan', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $suspendedTenants = Tenant::where('status', 'suspended')->count();
        $trialTenants = Tenant::where('status', 'trial')->count();
        $totalBranches = Branch::withoutGlobalScopes()->count();
        $pendingVerificationCount = SubscriptionPaymentSubmission::where('status', 'pending')->count();
        $expiringSoonCount = TenantSubscription::withoutGlobalScopes()
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->whereDate('current_period_end', '<=', now()->addDays(7)->toDateString())
            ->count();

        $query = Tenant::with(['branches' => fn ($q) => $q->withoutGlobalScopes()]);

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('slug', 'ilike', "%{$search}%");
            });
        }

        if ($planFilter !== '') {
            $matchingTenantIds = TenantSubscription::withoutGlobalScopes()
                ->whereHas('plan', fn ($q) => $q->where('code', $planFilter))
                ->whereIn('status', ['trial', 'active', 'past_due', 'pending_verification', 'suspended'])
                ->pluck('tenant_id');
            $query->whereIn('id', $matchingTenantIds);
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        $tenantIds = $tenants->pluck('id')->all();
        $latestSubscriptions = TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->whereIn('tenant_id', $tenantIds)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('tenant_id')
            ->map(fn ($group) => $group->first());

        $studentCounts = Student::withoutGlobalScopes()
            ->selectRaw('tenant_id, COUNT(*) as cnt')
            ->whereIn('tenant_id', $tenantIds)
            ->where('status', 'active')
            ->groupBy('tenant_id')
            ->pluck('cnt', 'tenant_id');

        $plans = SubscriptionPlan::orderBy('sort_order')->orderBy('price_pkr')->get();

        // Executive Platform Analytics
        $activeSubsForMrr = TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->whereIn('status', ['active', 'past_due'])
            ->get();
        $estimatedMrrPkr = round((float) $activeSubsForMrr->sum(fn ($s) => $s->plan ? $s->plan->effectiveMonthlyBasePkr() : 0.0), 2);

        $allLiveSubs = TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->whereIn('status', ['trial', 'active', 'past_due', 'pending_verification'])
            ->get();
        $planCounts = $allLiveSubs->groupBy(fn ($s) => $s->plan?->name ?? 'Unassigned')
            ->map(fn ($g) => $g->count());

        $planDistributionChart = [
            'data' => [
                'labels' => $planCounts->keys()->values()->all(),
                'datasets' => [
                    [
                        'data' => $planCounts->values()->all(),
                        'backgroundColor' => ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#0ea5e9', '#8b5cf6', '#64748b'],
                        'borderWidth' => 0,
                    ],
                ],
            ],
        ];

        $revLabels = [];
        $revSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $revLabels[] = $m->format('M Y');
            $revSeries[] = round((float) SubscriptionPayment::withoutGlobalScopes()
                ->whereBetween('paid_at', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])
                ->sum('amount_pkr'), 2);
        }

        $monthlyRevenueChart = [
            'data' => [
                'labels' => $revLabels,
                'datasets' => [
                    [
                        'label' => __('sms.super_admin.chart_revenue_label'),
                        'data' => $revSeries,
                        'backgroundColor' => '#6366f1',
                        'borderColor' => '#4f46e5',
                        'borderWidth' => 1,
                        'borderRadius' => 6,
                    ],
                ],
            ],
        ];

        $scheme = $request->getScheme();
        $baseDomain = config('app.base_domain', 'educore.test');
        $port = $request->getPort();
        $portSuffix = ($port && !in_array((int) $port, [80, 443], true)) ? ":{$port}" : '';

        return view('super-admin.dashboard', compact(
            'totalTenants',
            'activeTenants',
            'suspendedTenants',
            'trialTenants',
            'totalBranches',
            'pendingVerificationCount',
            'expiringSoonCount',
            'estimatedMrrPkr',
            'planDistributionChart',
            'monthlyRevenueChart',
            'tenants',
            'latestSubscriptions',
            'studentCounts',
            'plans',
            'planFilter',
            'statusFilter',
            'search',
            'scheme',
            'baseDomain',
            'portSuffix'
        ));
    }

    public function toggleStatus(Tenant $tenant): RedirectResponse
    {
        $newStatus = ($tenant->status === 'active') ? 'suspended' : 'active';
        $tenant->update(['status' => $newStatus]);

        PlatformAuditLog::create([
            'actor_user_id' => auth()->id(),
            'tenant_id' => $tenant->id,
            'action' => $newStatus === 'suspended' ? 'tenant_suspended_manual' : 'tenant_activated_manual',
            'metadata' => ['status' => $newStatus],
        ]);

        return redirect()->back()->with('success', "Tenant [{$tenant->name}] status updated to {$newStatus}.");
    }

    public function auditLogs(): View
    {
        $logs = PlatformAuditLog::with(['actor', 'tenant'])
            ->latest('created_at')
            ->paginate(25);

        return view('super-admin.audit-logs', compact('logs'));
    }

    public function downloadPaymentProof(SubscriptionPaymentSubmission $submission): StreamedResponse
    {
        if (!$submission->proof_path || !Storage::disk('local')->exists($submission->proof_path)) {
            abort(404, 'Proof document not found.');
        }

        return Storage::disk('local')->download($submission->proof_path);
    }
}
