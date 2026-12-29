<?php

namespace App\Modules\SuperAdmin\Livewire;

use App\Modules\Institute\Models\Tenant;
use App\Modules\SuperAdmin\Models\SubscriptionInvoice;
use App\Modules\SuperAdmin\Models\SubscriptionPaymentSubmission;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Models\TenantSubscription;
use App\Modules\SuperAdmin\Services\SubscriptionBillingService;
use App\Modules\SuperAdmin\Services\UsageMeteringService;
use Carbon\Carbon;
use Livewire\Component;

class TenantBillingConsole extends Component
{
    public ?string $selectedTenantId = null;
    public ?string $selectedPlanId = null;
    public bool $startTrial = false;
    public string $paymentMethod = '1bill';
    public string $usageMonth = '';

    // Grace period inline form
    public ?string $graceSubId = null;
    public int $graceDays = 7;
    public string $graceReason = '';

    // Reject proof inline form
    public ?string $rejectingSubmissionId = null;
    public string $rejectionReason = '';

    // Custom quota override inline form
    public ?string $quotaSubId = null;
    public ?int $customMaxBranches = null;
    public ?int $customMaxStudents = null;

    public ?string $successMessage = null;
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->usageMonth = now()->format('Y-m');
        $this->selectedTenantId = Tenant::latest()->value('id');
        $this->selectedPlanId = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price_pkr')
            ->value('id');
    }

    public function assignPlanAndGenerateInvoice(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        if (!$this->selectedTenantId || !$this->selectedPlanId) {
            $this->errorMessage = 'Select a Tenant and a Subscription Plan.';
            return;
        }

        try {
            $tenant = Tenant::findOrFail($this->selectedTenantId);
            $plan = SubscriptionPlan::findOrFail($this->selectedPlanId);
            $billing = app(SubscriptionBillingService::class);

            $sub = $billing->subscribeTenant($tenant, $plan, $this->startTrial, 14, auth()->user());
            $inv = $billing->generateInvoice($sub);

            $this->successMessage = "Assigned '{$plan->name}' to {$tenant->name}. Invoice #{$inv->invoice_number} generated.";
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function runMonthlyUsageBilling(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        try {
            $month = trim($this->usageMonth) !== '' ? trim($this->usageMonth) : now()->format('Y-m');
            $monthDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

            $synced = app(UsageMeteringService::class)->syncAllActiveTenantSnapshots($monthDate);
            $created = app(SubscriptionBillingService::class)->generateAllMonthlyUsageInvoices($monthDate);

            $this->successMessage = "Synced {$synced} usage snapshot(s) and generated {$created} monthly usage invoice(s) for {$month}.";
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function markInvoicePaid(string $invoiceId): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        try {
            $invoice = SubscriptionInvoice::findOrFail($invoiceId);
            $payment = app(SubscriptionBillingService::class)->recordPayment(
                $invoice,
                $this->paymentMethod,
                (float) $invoice->total_amount_pkr,
                null,
                auth()->user()
            );

            $this->successMessage = "Invoice #{$invoice->invoice_number} settled via {$payment->payment_method} (Ref: {$payment->payment_reference}).";
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function approveSubmission(string $submissionId): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        try {
            $submission = SubscriptionPaymentSubmission::findOrFail($submissionId);
            $payment = app(SubscriptionBillingService::class)->approvePaymentSubmission($submission, auth()->user());
            $this->successMessage = "Payment proof verified (Ref: {$payment->payment_reference}). Institute subscription is now active.";
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openRejectForm(string $submissionId): void
    {
        $this->rejectingSubmissionId = $submissionId;
        $this->rejectionReason = '';
    }

    public function cancelRejectForm(): void
    {
        $this->rejectingSubmissionId = null;
        $this->rejectionReason = '';
    }

    public function confirmRejectSubmission(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        if (!$this->rejectingSubmissionId) {
            return;
        }

        try {
            $submission = SubscriptionPaymentSubmission::findOrFail($this->rejectingSubmissionId);
            app(SubscriptionBillingService::class)->rejectPaymentSubmission($submission, $this->rejectionReason, auth()->user());
            $this->rejectingSubmissionId = null;
            $this->rejectionReason = '';
            $this->successMessage = 'Payment submission rejected and recorded in audit log.';
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openGraceForm(string $subId): void
    {
        $this->quotaSubId = null;
        $this->graceSubId = $subId;
        $this->graceDays = 7;
        $this->graceReason = '';
    }

    public function cancelGraceForm(): void
    {
        $this->graceSubId = null;
        $this->graceReason = '';
    }

    public function applyGracePeriod(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        if (!$this->graceSubId) {
            return;
        }

        try {
            $sub = TenantSubscription::withoutGlobalScopes()->findOrFail($this->graceSubId);
            $updated = app(SubscriptionBillingService::class)->grantGracePeriod($sub, $this->graceDays, $this->graceReason, auth()->user());
            $this->graceSubId = null;
            $this->graceReason = '';
            $this->successMessage = "Grace period extended to {$updated->grace_until?->format('Y-m-d')} for {$updated->tenant?->name}.";
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openQuotaForm(string $subId): void
    {
        $this->graceSubId = null;
        $sub = TenantSubscription::withoutGlobalScopes()->with('plan')->findOrFail($subId);
        $this->quotaSubId = $sub->id;
        $this->customMaxBranches = $sub->custom_max_branches;
        $this->customMaxStudents = $sub->custom_max_students;
    }

    public function cancelQuotaForm(): void
    {
        $this->quotaSubId = null;
        $this->customMaxBranches = null;
        $this->customMaxStudents = null;
    }

    public function saveCustomQuotas(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        if (!$this->quotaSubId) {
            return;
        }

        try {
            $sub = TenantSubscription::withoutGlobalScopes()->findOrFail($this->quotaSubId);
            $updated = app(SubscriptionBillingService::class)->updateCustomQuotas(
                $sub,
                $this->customMaxBranches ?: null,
                $this->customMaxStudents ?: null,
                auth()->user()
            );
            $this->quotaSubId = null;
            $this->successMessage = "Custom quotas updated for {$updated->tenant?->name}.";
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.super-admin.tenant-billing-console', [
            'tenants' => Tenant::orderBy('name')->get(),
            'plans' => SubscriptionPlan::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('price_pkr')
                ->get(),
            'subscriptions' => TenantSubscription::withoutGlobalScopes()
                ->with(['tenant', 'plan'])
                ->latest()
                ->get(),
            'invoices' => SubscriptionInvoice::with(['tenant', 'subscription.plan'])
                ->latest()
                ->limit(25)
                ->get(),
            'pendingSubmissions' => SubscriptionPaymentSubmission::with(['tenant', 'invoice', 'submitter'])
                ->where('status', 'pending')
                ->latest()
                ->get(),
            'recentSubmissions' => SubscriptionPaymentSubmission::with(['tenant', 'invoice', 'reviewer'])
                ->where('status', '!=', 'pending')
                ->latest('reviewed_at')
                ->limit(10)
                ->get(),
        ]);
    }
}
