<?php

namespace App\Console\Commands;

use App\Modules\SuperAdmin\Models\SubscriptionInvoice;
use App\Modules\SuperAdmin\Models\TenantSubscription;
use App\Modules\SuperAdmin\Services\SubscriptionBillingService;
use App\Modules\SuperAdmin\Services\UsageMeteringService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessSubscriptionLifecycleCommand extends Command
{
    protected $signature = 'educore:process-subscriptions
        {--grace-days=7 : Days after past_due before suspension}
        {--generate-usage : Force monthly usage invoice generation}
        {--usage-month= : Billing month (YYYY-MM) for usage invoices}';

    protected $description = 'Automate usage snapshots, monthly usage bills, renewal invoices, trial expiry, past-due grace period, and suspension lifecycle';

    public function handle(): int
    {
        $now = now();
        $graceDays = max(1, (int) $this->option('grace-days'));
        $billingService = app(SubscriptionBillingService::class);
        $meteringService = app(UsageMeteringService::class);

        // 0. Sync high-water mark usage snapshots for active & past-due tenants
        $snapshotsSynced = $meteringService->syncAllActiveTenantSnapshots($now);

        // 1. Pre-generate renewal invoices 7 days before active plan expiry
        $renewalsCreated = $billingService->generateDueRenewalInvoices(7);

        // 1b. Generate monthly usage invoices on the 1st of the month or when explicitly requested
        $usageCreated = 0;
        $usageMonthOption = $this->option('usage-month');
        $forceUsage = (bool) $this->option('generate-usage');

        if ($forceUsage || !empty($usageMonthOption) || $now->day === 1) {
            if (!empty($usageMonthOption)) {
                $usageTarget = Carbon::createFromFormat('Y-m', trim((string) $usageMonthOption))->startOfMonth();
            } elseif ($now->day === 1 && !$forceUsage) {
                $usageTarget = $now->copy()->subMonthNoOverflow()->startOfMonth();
            } else {
                $usageTarget = $now->copy()->startOfMonth();
            }

            $usageCreated = $billingService->generateAllMonthlyUsageInvoices($usageTarget);
        }

        // 2. Move expired trials into past_due with default grace period
        $expiredTrials = TenantSubscription::withoutGlobalScopes()
            ->where('status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', $now)
            ->get();

        $toPastDue = 0;
        foreach ($expiredTrials as $sub) {
            $sub->update([
                'status' => 'past_due',
                'grace_until' => $sub->grace_until ?? $now->copy()->addDays($graceDays),
                'grace_reason' => $sub->grace_reason ?? 'Default post-trial grace period',
            ]);
            $toPastDue++;
        }

        // 3. Move expired active subscriptions (without a paid next-cycle invoice) into past_due + grace
        $expiredActives = TenantSubscription::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereDate('current_period_end', '<', $now->toDateString())
            ->get();

        $activeToPastDue = 0;
        foreach ($expiredActives as $sub) {
            $hasPaidRenewal = SubscriptionInvoice::withoutGlobalScopes()
                ->where('tenant_subscription_id', $sub->id)
                ->where('status', 'paid')
                ->whereDate('billing_period_end', '>', $now->toDateString())
                ->exists();

            if ($hasPaidRenewal) {
                continue;
            }

            $sub->update([
                'status' => 'past_due',
                'grace_until' => $sub->grace_until ?? $now->copy()->addDays($graceDays),
                'grace_reason' => $sub->grace_reason ?? 'Automatic renewal grace period',
            ]);
            $activeToPastDue++;
        }

        // 4. Suspend past_due subscriptions whose grace window has elapsed
        $expiredGrace = TenantSubscription::withoutGlobalScopes()
            ->with('tenant')
            ->where('status', 'past_due')
            ->where(function ($q) use ($now, $graceDays) {
                $q->where(function ($q2) use ($now) {
                    $q2->whereNotNull('grace_until')->where('grace_until', '<', $now);
                })->orWhere(function ($q2) use ($now, $graceDays) {
                    $q2->whereNull('grace_until')->where('updated_at', '<', $now->copy()->subDays($graceDays));
                });
            })
            ->get();

        $suspended = 0;
        foreach ($expiredGrace as $sub) {
            $sub->update(['status' => 'suspended']);
            $sub->tenant?->update(['status' => 'suspended']);
            $suspended++;
        }

        $this->info("Synced {$snapshotsSynced} usage snapshot(s), generated {$renewalsCreated} renewal invoice(s) and {$usageCreated} monthly usage invoice(s), transitioned {$toPastDue} trial(s) and {$activeToPastDue} expired active plan(s) to past_due, and suspended {$suspended} overdue tenant(s).");

        return self::SUCCESS;
    }
}
