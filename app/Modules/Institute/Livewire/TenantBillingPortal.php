<?php

namespace App\Modules\Institute\Livewire;

use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Institute\Models\Branch;
use App\Modules\Student\Models\Student;
use App\Modules\SuperAdmin\Models\SubscriptionInvoice;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Services\QuotaEnforcementService;
use App\Modules\SuperAdmin\Services\SubscriptionBillingService;
use App\Modules\SuperAdmin\Services\UsageMeteringService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class TenantBillingPortal extends Component
{
    use WithFileUploads;

    public ?string $selectedInvoiceId = null;
    public string $paymentMethod = 'bank_transfer';
    public string $transactionReference = '';
    public string $notes = '';
    public $proofFile = null;

    public ?string $successMessage = null;
    public ?string $errorMessage = null;

    protected function authorizeActor(): User
    {
        $actor = auth()->user();
        if (!$actor) {
            throw new AuthenticationException('Unauthenticated.');
        }

        $tenant = app(TenantContext::class)->getTenant();
        if (!$actor->isSuperAdmin() && (!$tenant || $actor->tenant_id !== $tenant->id)) {
            throw new AuthorizationException('You do not belong to this workspace.');
        }

        if (!$actor->isSuperAdmin() && !$actor->can('institute.edit_settings')) {
            throw new AuthorizationException('You do not have permission to view or manage institute billing.');
        }

        return $actor;
    }

    public function mount(): void
    {
        $tenant = app(TenantContext::class)->getTenant();
        if ($tenant) {
            $this->selectedInvoiceId = SubscriptionInvoice::where('tenant_id', $tenant->id)
                ->where('status', 'unpaid')
                ->latest()
                ->value('id');
        }
    }

    public function submitProof(): void
    {
        $actor = $this->authorizeActor();
        $this->successMessage = null;
        $this->errorMessage = null;

        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            $this->errorMessage = __('sms.tenant_billing.err_no_tenant');
            return;
        }

        $this->validate([
            'selectedInvoiceId' => ['required', 'uuid'],
            'paymentMethod' => ['required', 'in:bank_transfer,1bill,jazzcash,easypaisa,card'],
            'transactionReference' => ['required', 'string', 'min:4', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proofFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $invoice = SubscriptionInvoice::where('tenant_id', $tenant->id)
            ->where('status', 'unpaid')
            ->findOrFail($this->selectedInvoiceId);

        try {
            $proofPath = null;
            if ($this->proofFile) {
                $proofPath = Storage::disk('local')->putFile(
                    "tenants/{$tenant->id}/billing-proofs",
                    $this->proofFile
                );
            }

            app(SubscriptionBillingService::class)->submitPaymentProof(
                $tenant,
                $invoice,
                $this->paymentMethod,
                trim($this->transactionReference),
                (float) $invoice->total_amount_pkr,
                $proofPath,
                $this->notes,
                $actor
            );

            $this->transactionReference = '';
            $this->notes = '';
            $this->proofFile = null;
            $this->successMessage = __('sms.tenant_billing.msg_proof_submitted', ['invoice' => $invoice->invoice_number]);
        } catch (\Throwable $e) {
            Log::error('Failed to submit subscription payment proof.', [
                'tenant_id' => $tenant->id,
                'invoice_id' => $invoice->id,
                'exception' => $e->getMessage(),
            ]);
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $tenant = app(TenantContext::class)->getTenant();
        $subscription = $tenant ? app(QuotaEnforcementService::class)->getActiveSubscription($tenant) : null;

        $branchesUsed = $tenant ? Branch::where('tenant_id', $tenant->id)->count() : 0;
        $studentsUsed = $tenant ? Student::where('tenant_id', $tenant->id)->where('status', 'active')->count() : 0;
        $staffUsed = $tenant ? User::where('tenant_id', $tenant->id)->where('status', 'active')->count() : 0;

        $invoices = $tenant
            ? SubscriptionInvoice::with('submissions')
                ->where('tenant_id', $tenant->id)
                ->latest()
                ->get()
            : collect();

        $unpaidInvoices = $invoices->where('status', 'unpaid')->values();

        $usageEstimate = ($tenant && $subscription && $subscription->plan && $subscription->plan->isPerStudentRent())
            ? app(UsageMeteringService::class)->estimateCurrentMonthUsage($tenant, $subscription->plan)
            : null;

        return view('livewire.institute.tenant-billing-portal', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'branchesUsed' => $branchesUsed,
            'studentsUsed' => $studentsUsed,
            'staffUsed' => $staffUsed,
            'invoices' => $invoices,
            'unpaidInvoices' => $unpaidInvoices,
            'usageEstimate' => $usageEstimate,
            'availablePlans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->orderBy('price_pkr')->get(),
        ]);
    }
}
