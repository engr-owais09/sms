<?php

namespace App\Modules\Institute\Livewire;

use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\SuperAdmin\Exceptions\QuotaExceededException;
use App\Modules\SuperAdmin\Services\QuotaEnforcementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Component;

class BranchManager extends Component
{
    public ?string $editingBranchId = null;

    public string $name = '';
    public string $code = '';
    public string $city = '';
    public string $phone = '';
    public string $address = '';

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

        if (!$actor->isSuperAdmin() && !$actor->can('branch.manage') && !$actor->can('institute.edit_settings')) {
            throw new AuthorizationException('You do not have permission to manage campuses and branches.');
        }

        return $actor;
    }

    public function saveBranch(): void
    {
        $this->authorizeActor();
        $this->successMessage = null;
        $this->errorMessage = null;

        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            $this->errorMessage = __('sms.branches.err_no_tenant');
            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'city' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $normalizedCode = trim($this->code) !== ''
            ? strtoupper(trim($this->code))
            : ('BR-' . strtoupper(Str::random(4)));

        $duplicateQuery = Branch::withTrashed()
            ->where('tenant_id', $tenant->id)
            ->where('code', $normalizedCode);

        if ($this->editingBranchId) {
            $duplicateQuery->where('id', '!=', $this->editingBranchId);
        }

        if ($duplicateQuery->exists()) {
            $this->errorMessage = __('sms.branches.err_duplicate_code', ['code' => $normalizedCode]);
            return;
        }

        try {
            if ($this->editingBranchId) {
                $branch = Branch::where('tenant_id', $tenant->id)->findOrFail($this->editingBranchId);
                $branch->update([
                    'name' => trim($this->name),
                    'code' => $normalizedCode,
                    'city' => trim($this->city),
                    'phone' => trim($this->phone) !== '' ? trim($this->phone) : null,
                    'address' => trim($this->address) !== '' ? trim($this->address) : null,
                ]);

                $this->resetForm();
                $this->successMessage = __('sms.branches.msg_updated', ['name' => $branch->name]);
                return;
            }

            $branch = app(TenantProvisioningService::class)->createBranch($tenant, [
                'name' => trim($this->name),
                'code' => $normalizedCode,
                'city' => trim($this->city),
                'phone' => trim($this->phone) !== '' ? trim($this->phone) : null,
                'address' => trim($this->address) !== '' ? trim($this->address) : null,
                'is_main' => false,
                'status' => 'active',
            ]);

            $this->resetForm();
            $this->successMessage = __('sms.branches.msg_created', ['name' => $branch->name]);
        } catch (QuotaExceededException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            Log::error('Failed to save campus branch.', [
                'tenant_id' => $tenant->id,
                'branch_id' => $this->editingBranchId,
                'exception' => $e->getMessage(),
            ]);
            $this->errorMessage = __('sms.branches.err_save_failed');
        }
    }

    public function editBranch(string $branchId): void
    {
        $this->authorizeActor();
        $this->successMessage = null;
        $this->errorMessage = null;
        $this->resetValidation();

        $tenant = app(TenantContext::class)->getTenant();
        $branch = Branch::where('tenant_id', $tenant?->id)->findOrFail($branchId);

        $this->editingBranchId = $branch->id;
        $this->name = $branch->name;
        $this->code = $branch->code;
        $this->city = $branch->city ?? '';
        $this->phone = $branch->phone ?? '';
        $this->address = $branch->address ?? '';
    }

    public function cancelEdit(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;
        $this->resetForm();
    }

    public function toggleStatus(string $branchId): void
    {
        $this->authorizeActor();
        $this->successMessage = null;
        $this->errorMessage = null;

        $tenant = app(TenantContext::class)->getTenant();
        $branch = Branch::where('tenant_id', $tenant?->id)->findOrFail($branchId);

        if ($branch->is_main) {
            $this->errorMessage = __('sms.branches.err_main_deactivate');
            return;
        }

        $branch->status = $branch->status === 'active' ? 'inactive' : 'active';
        $branch->save();

        $this->successMessage = $branch->status === 'active'
            ? __('sms.branches.msg_activated', ['name' => $branch->name])
            : __('sms.branches.msg_deactivated', ['name' => $branch->name]);
    }

    public function deleteBranch(string $branchId): void
    {
        $this->authorizeActor();
        $this->successMessage = null;
        $this->errorMessage = null;

        $tenant = app(TenantContext::class)->getTenant();
        $branch = Branch::where('tenant_id', $tenant?->id)
            ->withCount(['users', 'students'])
            ->findOrFail($branchId);

        if ($branch->is_main) {
            $this->errorMessage = __('sms.branches.err_main_delete');
            return;
        }

        if ($branch->users_count > 0 || $branch->students_count > 0) {
            $this->errorMessage = __('sms.branches.err_in_use', [
                'staff' => $branch->users_count,
                'students' => $branch->students_count,
            ]);
            return;
        }

        $branchName = $branch->name;
        $branch->delete();

        if ($this->editingBranchId === $branchId) {
            $this->resetForm();
        }

        $this->successMessage = __('sms.branches.msg_deleted', ['name' => $branchName]);
    }

    protected function resetForm(): void
    {
        $this->editingBranchId = null;
        $this->name = '';
        $this->code = '';
        $this->city = '';
        $this->phone = '';
        $this->address = '';
        $this->resetValidation();
    }

    public function render()
    {
        $tenant = app(TenantContext::class)->getTenant();
        $branches = $tenant
            ? Branch::where('tenant_id', $tenant->id)
                ->withCount(['users', 'students'])
                ->orderByDesc('is_main')
                ->orderBy('name')
                ->get()
            : collect();

        $activeSub = $tenant ? app(QuotaEnforcementService::class)->getActiveSubscription($tenant) : null;
        $usedBranches = $branches->count();
        $unlimitedBranches = (bool) $activeSub?->hasUnlimitedBranches();
        $maxBranches = $unlimitedBranches ? null : $activeSub?->effectiveMaxBranches();

        return view('livewire.institute.branch-manager', [
            'tenant' => $tenant,
            'branches' => $branches,
            'usedBranches' => $usedBranches,
            'maxBranches' => $maxBranches,
            'unlimitedBranches' => $unlimitedBranches,
        ]);
    }
}
