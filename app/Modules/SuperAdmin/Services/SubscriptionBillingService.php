<?php

namespace App\Modules\SuperAdmin\Services;

use App\Core\Tenancy\PostgresTenantContext;
use App\Models\User;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Student\Models\Student;
use App\Modules\SuperAdmin\Models\PlatformAuditLog;
use App\Modules\SuperAdmin\Models\SubscriptionInvoice;
use App\Modules\SuperAdmin\Models\SubscriptionPayment;
use App\Modules\SuperAdmin\Models\SubscriptionPaymentSubmission;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Models\TenantSubscription;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SubscriptionBillingService
{
    public function subscribeTenant(
        Tenant $tenant,
        SubscriptionPlan $plan,
        bool $startTrial = false,
        int $trialDays = 14,
        ?User $actor = null
    ): TenantSubscription {
        return DB::transaction(function () use ($tenant, $plan, $startTrial, $trialDays, $actor) {
            PostgresTenantContext::set($tenant->id);

            // Cancel any prior active/trial/past_due subscriptions
            TenantSubscription::where('tenant_id', $tenant->id)
                ->whereIn('status', ['trial', 'active', 'past_due'])
                ->update(['status' => 'cancelled']);

            $start = now()->toDateString();
            $end = now()->addMonths($plan->durationMonths())->toDateString();

            $sub = TenantSubscription::create([
                'tenant_id' => $tenant->id,
                'subscription_plan_id' => $plan->id,
                'status' => $startTrial ? 'trial' : 'active',
                'trial_ends_at' => $startTrial ? now()->addDays($trialDays) : null,
                'current_period_start' => $start,
                'current_period_end' => $end,
                'auto_renew' => true,
            ]);

            $tenant->update(['status' => $startTrial ? 'trial' : 'active']);

            PlatformAuditLog::create([
                'actor_user_id' => $actor?->id,
                'tenant_id' => $tenant->id,
                'action' => 'plan_assigned',
                'metadata' => [
                    'plan_code' => $plan->code,
                    'status' => $sub->status,
                ],
            ]);

            return $sub;
        });
    }

    public function generateInvoice(TenantSubscription $subscription, float $discountPkr = 0.00): SubscriptionInvoice
    {
        return DB::transaction(function () use ($subscription, $discountPkr) {
            PostgresTenantContext::set($subscription->tenant_id);
            $subscription->loadMissing('plan');
            $periodStart = $subscription->current_period_start->toDateString();
            $isSplitBilling = $subscription->plan->isPerStudentRent();
            $invoiceType = $isSplitBilling ? 'base_term' : 'subscription';

            $existing = SubscriptionInvoice::where('tenant_id', $subscription->tenant_id)
                ->where('tenant_subscription_id', $subscription->id)
                ->where('invoice_type', $invoiceType)
                ->where('billing_period_start', $periodStart)
                ->first();

            if ($existing) {
                return $existing;
            }

            $studentCount = Student::withoutGlobalScopes()
                ->where('tenant_id', $subscription->tenant_id)
                ->where('status', 'active')
                ->count();

            $base = (float) $subscription->plan->price_pkr;
            $perStudentRate = (float) $subscription->plan->per_student_rate_pkr;
            $campusAddon = 0.00;
            $extraCampuses = 0;
            $usageBreakdown = null;

            if ($isSplitBilling) {
                // Method A Split Billing: base_term invoice charges ONLY the chosen term base fee.
                // Active student progressive slabs & extra campus add-ons are billed monthly.
                $overage = 0.00;
                $usageBreakdown = [
                    'mode' => 'base_term',
                    'duration_months' => $subscription->plan->durationMonths(),
                    'included_campuses' => (int) $subscription->plan->included_campuses,
                    'extra_campus_rate_pkr' => (float) $subscription->plan->extra_campus_rate_pkr,
                ];
            } else {
                $includedStudents = $subscription->effectiveMaxStudents();
                $overageStudents = max(0, $studentCount - $includedStudents);
                $overage = round($overageStudents * $perStudentRate, 2);
            }

            $total = max(0.00, round($base + $overage + $campusAddon - $discountPkr, 2));
            $invNumber = 'SAAS-' . now()->format('Ym') . '-' . strtoupper(substr(uniqid(), -6));

            return SubscriptionInvoice::create([
                'tenant_id' => $subscription->tenant_id,
                'tenant_subscription_id' => $subscription->id,
                'invoice_number' => $invNumber,
                'invoice_type' => $invoiceType,
                'billing_period_start' => $periodStart,
                'billing_period_end' => $subscription->current_period_end->toDateString(),
                'base_amount_pkr' => $base,
                'overage_amount_pkr' => $overage,
                'campus_addon_amount_pkr' => $campusAddon,
                'discount_amount_pkr' => $discountPkr,
                'total_amount_pkr' => $total,
                'active_student_count' => $studentCount,
                'extra_campus_count' => $extraCampuses,
                'usage_breakdown_json' => $usageBreakdown,
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => $total <= 0 ? 'paid' : 'unpaid',
                'paid_at' => $total <= 0 ? now() : null,
            ]);
        });
    }

    public function generateMonthlyUsageInvoice(
        TenantSubscription $subscription,
        ?CarbonInterface $forMonth = null,
        float $discountPkr = 0.00
    ): ?SubscriptionInvoice {
        $subscription->loadMissing('plan');
        if (!$subscription->plan || !$subscription->plan->isPerStudentRent()) {
            return null;
        }

        if (!in_array($subscription->status, ['active', 'past_due'], true)) {
            return null;
        }

        $monthDate = ($forMonth ? Carbon::instance($forMonth) : now())->startOfMonth();
        $monthKey = $monthDate->format('Y-m');
        $periodStart = $monthDate->toDateString();
        $periodEnd = $monthDate->copy()->endOfMonth()->toDateString();

        return DB::transaction(function () use ($subscription, $monthDate, $monthKey, $periodStart, $periodEnd, $discountPkr) {
            PostgresTenantContext::set($subscription->tenant_id);

            $existing = SubscriptionInvoice::where('tenant_id', $subscription->tenant_id)
                ->where('tenant_subscription_id', $subscription->id)
                ->where('invoice_type', 'monthly_usage')
                ->whereDate('billing_period_start', $periodStart)
                ->first();

            if ($existing) {
                return $existing;
            }

            $metering = app(UsageMeteringService::class);
            $counts = $metering->resolveMonthlyBillableCounts($subscription->tenant_id, $monthKey);
            $studentCalc = $metering->calculateProgressiveStudentRent(
                $counts['billable_students'],
                $subscription->plan->resolvedStudentSlabs(),
                (float) $subscription->plan->per_student_rate_pkr
            );
            $campusCalc = $metering->calculateCampusAddon(
                $counts['billable_campuses'],
                (int) $subscription->plan->included_campuses,
                (float) $subscription->plan->extra_campus_rate_pkr
            );

            $total = max(0.00, round($studentCalc['total_pkr'] + $campusCalc['total_pkr'] - $discountPkr, 2));
            $invNumber = 'USG-' . $monthDate->format('Ym') . '-' . strtoupper(substr(uniqid(), -6));

            $invoice = SubscriptionInvoice::create([
                'tenant_id' => $subscription->tenant_id,
                'tenant_subscription_id' => $subscription->id,
                'invoice_number' => $invNumber,
                'invoice_type' => 'monthly_usage',
                'billing_period_start' => $periodStart,
                'billing_period_end' => $periodEnd,
                'base_amount_pkr' => 0.00,
                'overage_amount_pkr' => $studentCalc['total_pkr'],
                'campus_addon_amount_pkr' => $campusCalc['total_pkr'],
                'discount_amount_pkr' => $discountPkr,
                'total_amount_pkr' => $total,
                'active_student_count' => $counts['billable_students'],
                'extra_campus_count' => $campusCalc['extra_campuses'],
                'usage_breakdown_json' => [
                    'billing_month' => $monthKey,
                    'counts' => $counts,
                    'student_slabs' => $studentCalc,
                    'campus_addon' => $campusCalc,
                ],
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => $total <= 0 ? 'paid' : 'unpaid',
                'paid_at' => $total <= 0 ? now() : null,
            ]);

            PlatformAuditLog::create([
                'tenant_id' => $subscription->tenant_id,
                'action' => 'monthly_usage_invoice_generated',
                'metadata' => [
                    'invoice_number' => $invNumber,
                    'billing_month' => $monthKey,
                    'billable_students' => $counts['billable_students'],
                    'extra_campuses' => $campusCalc['extra_campuses'],
                    'total_pkr' => $total,
                ],
            ]);

            return $invoice;
        });
    }

    public function generateAllMonthlyUsageInvoices(?CarbonInterface $forMonth = null): int
    {
        $monthDate = ($forMonth ? Carbon::instance($forMonth) : now())->startOfMonth();
        $periodStart = $monthDate->toDateString();

        $subs = TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->whereIn('status', ['active', 'past_due'])
            ->get();

        $createdCount = 0;
        foreach ($subs as $sub) {
            if (!$sub->plan || !$sub->plan->isPerStudentRent()) {
                continue;
            }

            $alreadyExists = SubscriptionInvoice::withoutGlobalScopes()
                ->where('tenant_id', $sub->tenant_id)
                ->where('tenant_subscription_id', $sub->id)
                ->where('invoice_type', 'monthly_usage')
                ->whereDate('billing_period_start', $periodStart)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $invoice = $this->generateMonthlyUsageInvoice($sub, $monthDate);
            if ($invoice) {
                $createdCount++;
            }
        }

        return $createdCount;
    }

    public function recordPayment(
        SubscriptionInvoice $invoice,
        string $method,
        float $amountPkr,
        ?string $reference = null,
        ?User $actor = null
    ): SubscriptionPayment {
        if ($amountPkr <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($invoice, $method, $amountPkr, $reference, $actor) {
            PostgresTenantContext::set($invoice->tenant_id);
            $locked = SubscriptionInvoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'unpaid') {
                throw new RuntimeException("Invoice #{$locked->invoice_number} is already {$locked->status}.");
            }

            if (round($amountPkr, 2) < round((float) $locked->total_amount_pkr, 2)) {
                throw new InvalidArgumentException('Partial SaaS subscription payments are not supported.');
            }

            $ref = $reference ?: 'PAY-' . strtoupper(substr(uniqid(), -8));

            $payment = SubscriptionPayment::create([
                'tenant_id' => $locked->tenant_id,
                'subscription_invoice_id' => $locked->id,
                'payment_reference' => $ref,
                'payment_method' => $method,
                'amount_pkr' => $amountPkr,
                'paid_at' => now(),
            ]);

            $locked->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // Reactivate subscription & tenant if past_due or suspended
            $sub = TenantSubscription::find($locked->tenant_subscription_id);
            if ($sub && in_array($sub->status, ['trial', 'past_due', 'suspended'], true)) {
                $sub->update(['status' => 'active']);
            }
            if ($locked->tenant) {
                $locked->tenant->update(['status' => 'active']);
            }

            PlatformAuditLog::create([
                'actor_user_id' => $actor?->id,
                'tenant_id' => $locked->tenant_id,
                'action' => 'invoice_marked_paid',
                'metadata' => [
                    'invoice_number' => $locked->invoice_number,
                    'amount_pkr' => $amountPkr,
                    'method' => $method,
                ],
            ]);

            return $payment;
        });
    }

    public function enforceOverdueSuspensions(): int
    {
        $overdueInvoices = SubscriptionInvoice::with(['subscription', 'tenant'])
            ->where('status', 'unpaid')
            ->where('due_date', '<', now()->toDateString())
            ->get();

        $suspendedCount = 0;

        foreach ($overdueInvoices as $inv) {
            DB::transaction(function () use ($inv, &$suspendedCount) {
                if ($inv->subscription && $inv->subscription->status !== 'suspended') {
                    $inv->subscription->update(['status' => 'suspended']);
                }
                if ($inv->tenant && $inv->tenant->status !== 'suspended') {
                    $inv->tenant->update(['status' => 'suspended']);
                    $suspendedCount++;

                    PlatformAuditLog::create([
                        'tenant_id' => $inv->tenant_id,
                        'action' => 'tenant_suspended_overdue',
                        'metadata' => ['invoice_number' => $inv->invoice_number],
                    ]);
                }
            });
        }

        return $suspendedCount;
    }

    public function grantGracePeriod(
        TenantSubscription $subscription,
        int $extraDays,
        string $reason,
        ?User $actor = null
    ): TenantSubscription {
        if ($extraDays < 1 || $extraDays > 90) {
            throw new InvalidArgumentException('Grace period must be between 1 and 90 days.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('A reason is required to grant a grace period.');
        }

        return DB::transaction(function () use ($subscription, $extraDays, $trimmedReason, $actor) {
            PostgresTenantContext::set($subscription->tenant_id);
            $locked = TenantSubscription::with('tenant')->where('id', $subscription->id)->lockForUpdate()->firstOrFail();

            $baseDate = ($locked->grace_until && $locked->grace_until->isFuture())
                ? $locked->grace_until->copy()
                : now();

            $locked->grace_until = $baseDate->addDays($extraDays);
            $locked->grace_reason = $trimmedReason;

            if ($locked->status === 'suspended') {
                $locked->status = 'past_due';
            }
            $locked->save();

            if ($locked->tenant && $locked->tenant->status === 'suspended') {
                $locked->tenant->update(['status' => 'active']);
            }

            PlatformAuditLog::create([
                'actor_user_id' => $actor?->id,
                'tenant_id' => $locked->tenant_id,
                'action' => 'grace_period_granted',
                'metadata' => [
                    'extra_days' => $extraDays,
                    'grace_until' => $locked->grace_until->toIso8601String(),
                    'reason' => $trimmedReason,
                ],
            ]);

            return $locked->fresh(['tenant', 'plan']);
        });
    }

    public function updateCustomQuotas(
        TenantSubscription $subscription,
        ?int $maxBranches,
        ?int $maxStudents,
        ?User $actor = null
    ): TenantSubscription {
        if ($maxBranches !== null && $maxBranches < 1) {
            throw new InvalidArgumentException('Custom branch limit must be at least 1.');
        }
        if ($maxStudents !== null && $maxStudents < 1) {
            throw new InvalidArgumentException('Custom student limit must be at least 1.');
        }

        return DB::transaction(function () use ($subscription, $maxBranches, $maxStudents, $actor) {
            PostgresTenantContext::set($subscription->tenant_id);
            $locked = TenantSubscription::where('id', $subscription->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'custom_max_branches' => $maxBranches,
                'custom_max_students' => $maxStudents,
            ]);

            PlatformAuditLog::create([
                'actor_user_id' => $actor?->id,
                'tenant_id' => $locked->tenant_id,
                'action' => 'quotas_updated',
                'metadata' => [
                    'custom_max_branches' => $maxBranches,
                    'custom_max_students' => $maxStudents,
                ],
            ]);

            return $locked->fresh(['tenant', 'plan']);
        });
    }

    public function submitPaymentProof(
        Tenant $tenant,
        SubscriptionInvoice $invoice,
        string $method,
        string $reference,
        float $amountPkr,
        ?string $proofPath = null,
        ?string $notes = null,
        ?User $actor = null
    ): SubscriptionPaymentSubmission {
        if ($invoice->tenant_id !== $tenant->id) {
            throw new InvalidArgumentException('Invoice does not belong to this institute.');
        }

        if ($invoice->status !== 'unpaid') {
            throw new RuntimeException("Invoice #{$invoice->invoice_number} is already {$invoice->status}.");
        }

        if (!in_array($method, ['bank_transfer', '1bill', 'jazzcash', 'easypaisa', 'card'], true)) {
            throw new InvalidArgumentException('Invalid payment method.');
        }

        if ($amountPkr <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $trimmedRef = trim($reference);
        if (strlen($trimmedRef) < 4) {
            throw new InvalidArgumentException('Transaction reference must be at least 4 characters.');
        }

        return DB::transaction(function () use ($tenant, $invoice, $method, $trimmedRef, $amountPkr, $proofPath, $notes, $actor) {
            PostgresTenantContext::set($tenant->id);

            $duplicate = SubscriptionPaymentSubmission::where('tenant_id', $tenant->id)
                ->where('subscription_invoice_id', $invoice->id)
                ->where('transaction_reference', $trimmedRef)
                ->where('status', 'pending')
                ->exists();

            if ($duplicate) {
                throw new RuntimeException("A pending verification already exists for reference '{$trimmedRef}'.");
            }

            $submission = SubscriptionPaymentSubmission::create([
                'tenant_id' => $tenant->id,
                'subscription_invoice_id' => $invoice->id,
                'submitted_by_user_id' => $actor?->id,
                'payment_method' => $method,
                'transaction_reference' => $trimmedRef,
                'amount_pkr' => $amountPkr,
                'proof_path' => $proofPath,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'status' => 'pending',
            ]);

            PlatformAuditLog::create([
                'actor_user_id' => $actor?->id,
                'tenant_id' => $tenant->id,
                'action' => 'payment_proof_submitted',
                'metadata' => [
                    'invoice_number' => $invoice->invoice_number,
                    'method' => $method,
                    'reference' => $trimmedRef,
                    'amount_pkr' => $amountPkr,
                ],
            ]);

            return $submission;
        });
    }

    public function approvePaymentSubmission(
        SubscriptionPaymentSubmission $submission,
        User $reviewer
    ): SubscriptionPayment {
        return DB::transaction(function () use ($submission, $reviewer) {
            PostgresTenantContext::set($submission->tenant_id);
            $locked = SubscriptionPaymentSubmission::where('id', $submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException("Payment submission is already {$locked->status}.");
            }

            $invoice = SubscriptionInvoice::where('tenant_id', $locked->tenant_id)
                ->findOrFail($locked->subscription_invoice_id);

            $payment = $this->recordPayment(
                $invoice,
                $locked->payment_method,
                (float) $locked->amount_pkr,
                $locked->transaction_reference,
                $reviewer
            );

            $sub = TenantSubscription::with('plan')->find($invoice->tenant_subscription_id);
            if ($sub) {
                $wasTrialOrPending = in_array($sub->status, ['trial', 'pending_verification'], true);
                $sub->status = 'active';
                $sub->grace_until = null;
                $sub->grace_reason = null;
                $sub->trial_ends_at = null;

                if ($wasTrialOrPending) {
                    $sub->custom_max_branches = null;
                    $sub->custom_max_students = null;
                }

                if ($invoice->invoice_type !== 'monthly_usage') {
                    if ($sub->plan && $sub->current_period_end->isPast()) {
                        $sub->current_period_start = now()->toDateString();
                        $sub->current_period_end = now()->addMonths($sub->plan->durationMonths())->toDateString();
                    } elseif ($invoice->billing_period_end->greaterThan($sub->current_period_end)) {
                        $sub->current_period_start = $invoice->billing_period_start->toDateString();
                        $sub->current_period_end = $invoice->billing_period_end->toDateString();
                    }
                }

                $sub->save();
            }

            Tenant::where('id', $locked->tenant_id)->update(['status' => 'active']);

            $locked->update([
                'status' => 'approved',
                'reviewed_by_user_id' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            PlatformAuditLog::create([
                'actor_user_id' => $reviewer->id,
                'tenant_id' => $locked->tenant_id,
                'action' => 'payment_submission_approved',
                'metadata' => [
                    'submission_id' => $locked->id,
                    'invoice_number' => $invoice->invoice_number,
                    'reference' => $locked->transaction_reference,
                    'amount_pkr' => (float) $locked->amount_pkr,
                ],
            ]);

            return $payment;
        });
    }

    public function rejectPaymentSubmission(
        SubscriptionPaymentSubmission $submission,
        string $reason,
        User $reviewer
    ): SubscriptionPaymentSubmission {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($submission, $trimmedReason, $reviewer) {
            PostgresTenantContext::set($submission->tenant_id);
            $locked = SubscriptionPaymentSubmission::where('id', $submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new RuntimeException("Payment submission is already {$locked->status}.");
            }

            $locked->update([
                'status' => 'rejected',
                'rejection_reason' => $trimmedReason,
                'reviewed_by_user_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            PlatformAuditLog::create([
                'actor_user_id' => $reviewer->id,
                'tenant_id' => $locked->tenant_id,
                'action' => 'payment_submission_rejected',
                'metadata' => [
                    'submission_id' => $locked->id,
                    'reference' => $locked->transaction_reference,
                    'reason' => $trimmedReason,
                ],
            ]);

            return $locked->fresh(['tenant', 'invoice']);
        });
    }

    public function generateDueRenewalInvoices(int $daysBeforeExpiry = 7): int
    {
        $cutoff = now()->addDays(max(0, $daysBeforeExpiry))->toDateString();

        $dueSubs = TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->where('status', 'active')
            ->where('auto_renew', true)
            ->whereDate('current_period_end', '<=', $cutoff)
            ->get();

        $createdCount = 0;

        foreach ($dueSubs as $sub) {
            if (!$sub->plan) {
                continue;
            }

            $nextStart = $sub->current_period_end->copy()->toDateString();
            $nextEnd = $sub->current_period_end->copy()->addMonths($sub->plan->durationMonths())->toDateString();
            $isSplitBilling = $sub->plan->isPerStudentRent();
            $invoiceType = $isSplitBilling ? 'base_term' : 'subscription';

            $exists = SubscriptionInvoice::withoutGlobalScopes()
                ->where('tenant_id', $sub->tenant_id)
                ->where('tenant_subscription_id', $sub->id)
                ->where('invoice_type', $invoiceType)
                ->whereDate('billing_period_start', $nextStart)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::transaction(function () use ($sub, $nextStart, $nextEnd, $isSplitBilling, $invoiceType, &$createdCount) {
                PostgresTenantContext::set($sub->tenant_id);

                $studentCount = Student::withoutGlobalScopes()
                    ->where('tenant_id', $sub->tenant_id)
                    ->where('status', 'active')
                    ->count();

                $base = (float) $sub->plan->price_pkr;
                $perStudentRate = (float) $sub->plan->per_student_rate_pkr;
                if ($isSplitBilling) {
                    $overage = 0.00;
                    $usageBreakdown = [
                        'mode' => 'base_term',
                        'duration_months' => $sub->plan->durationMonths(),
                        'included_campuses' => (int) $sub->plan->included_campuses,
                        'extra_campus_rate_pkr' => (float) $sub->plan->extra_campus_rate_pkr,
                    ];
                } else {
                    $overageStudents = max(0, $studentCount - $sub->effectiveMaxStudents());
                    $overage = round($overageStudents * $perStudentRate, 2);
                    $usageBreakdown = null;
                }

                $total = max(0.00, round($base + $overage, 2));
                $invNumber = 'SAAS-' . now()->format('Ym') . '-' . strtoupper(substr(uniqid(), -6));

                SubscriptionInvoice::create([
                    'tenant_id' => $sub->tenant_id,
                    'tenant_subscription_id' => $sub->id,
                    'invoice_number' => $invNumber,
                    'invoice_type' => $invoiceType,
                    'billing_period_start' => $nextStart,
                    'billing_period_end' => $nextEnd,
                    'base_amount_pkr' => $base,
                    'overage_amount_pkr' => $overage,
                    'campus_addon_amount_pkr' => 0.00,
                    'discount_amount_pkr' => 0.00,
                    'total_amount_pkr' => $total,
                    'active_student_count' => $studentCount,
                    'extra_campus_count' => 0,
                    'usage_breakdown_json' => $usageBreakdown,
                    'due_date' => $nextStart,
                    'status' => $total <= 0 ? 'paid' : 'unpaid',
                    'paid_at' => $total <= 0 ? now() : null,
                ]);

                $createdCount++;
            });
        }

        return $createdCount;
    }
}
