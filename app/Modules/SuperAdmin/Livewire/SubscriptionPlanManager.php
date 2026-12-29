<?php

namespace App\Modules\SuperAdmin\Livewire;

use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Services\SubscriptionPlanService;
use App\Modules\SuperAdmin\Services\UsageMeteringService;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class SubscriptionPlanManager extends Component
{
    public ?string $editingPlanId = null;

    public string $code = '';
    public string $name = '';
    public string $description = '';
    public string $billingCycle = 'monthly';
    public string $pricingModel = 'flat_overage';
    public float $pricePkr = 15000.00;
    public float $perStudentRatePkr = 0.00;
    public int $includedCampuses = 1;
    public float $extraCampusRatePkr = 0.00;
    public bool $unlimitedCampuses = false;
    public bool $unlimitedStudents = false;
    public float $slab1Rate = 40.00;
    public float $slab2Rate = 30.00;
    public float $slab3Rate = 25.00;
    public float $slab4Rate = 20.00;
    public string $promoBadge = '';
    public ?float $promoPricePkr = null;
    public float $discountPercentage = 0.00;
    public int $maxBranches = 1;
    public int $maxStudents = 250;
    public int $maxStaff = 30;

    public ?string $successMessage = null;
    public ?string $errorMessage = null;

    public function seedDefaults(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;
        (new SubscriptionPlanService())->seedDefaultPlans();
        $this->successMessage = 'Default SaaS plans seeded successfully!';
    }

    public function seedFlexibleCatalog(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $this->successMessage = 'Flexible per-student and multi-year promotional plans seeded successfully!';
    }

    public function editPlan(string $planId): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $plan = SubscriptionPlan::findOrFail($planId);
        $this->editingPlanId = $plan->id;
        $this->code = $plan->code;
        $this->name = $plan->name;
        $this->description = $plan->description ?? '';
        $this->billingCycle = $plan->billing_cycle;
        $this->pricingModel = $plan->pricing_model ?? 'flat_overage';
        $this->pricePkr = (float) $plan->price_pkr;
        $this->perStudentRatePkr = (float) $plan->per_student_rate_pkr;
        $this->includedCampuses = max(1, (int) ($plan->included_campuses ?? 1));
        $this->extraCampusRatePkr = (float) ($plan->extra_campus_rate_pkr ?? 0.00);
        $this->unlimitedCampuses = (bool) $plan->unlimited_campuses;
        $this->unlimitedStudents = (bool) $plan->unlimited_students;
        $slabs = $plan->resolvedStudentSlabs();
        $this->slab1Rate = (float) ($slabs[0]['rate_pkr'] ?? 40.00);
        $this->slab2Rate = (float) ($slabs[1]['rate_pkr'] ?? 30.00);
        $this->slab3Rate = (float) ($slabs[2]['rate_pkr'] ?? 25.00);
        $this->slab4Rate = (float) ($slabs[3]['rate_pkr'] ?? 20.00);
        $this->promoBadge = $plan->promo_badge ?? '';
        $this->promoPricePkr = $plan->promo_price_pkr !== null ? (float) $plan->promo_price_pkr : null;
        $this->discountPercentage = (float) $plan->discount_percentage;
        $this->maxBranches = (int) $plan->max_branches;
        $this->maxStudents = (int) $plan->max_students;
        $this->maxStaff = (int) $plan->max_staff;
    }

    public function cancelEdit(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;
        $this->resetForm();
    }

    public function createPlan(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $normalizedCode = strtolower(trim($this->code));
        $trimmedName = trim($this->name);

        if (!$normalizedCode || !$trimmedName) {
            $this->errorMessage = 'Plan Code and Name are required.';
            return;
        }

        if ($this->pricePkr < 0 || $this->perStudentRatePkr < 0 || $this->extraCampusRatePkr < 0 || $this->includedCampuses < 1 || $this->maxBranches < 1 || $this->maxStudents < 1 || $this->maxStaff < 1) {
            $this->errorMessage = 'Prices cannot be negative and capacity limits must be at least 1.';
            return;
        }

        $duplicateQuery = SubscriptionPlan::where('code', $normalizedCode);
        if ($this->editingPlanId) {
            $duplicateQuery->where('id', '!=', $this->editingPlanId);
        }
        if ($duplicateQuery->exists()) {
            $this->errorMessage = "Plan code '{$normalizedCode}' is already in use.";
            return;
        }

        $durationMonths = match ($this->billingCycle) {
            'triennial' => 36,
            'biennial' => 24,
            'yearly' => 12,
            default => 1,
        };

        $studentSlabs = $this->pricingModel === 'base_plus_student'
            ? UsageMeteringService::buildDefaultSlabs($this->slab1Rate, $this->slab2Rate, $this->slab3Rate, $this->slab4Rate)
            : null;

        $payload = [
            'code' => $normalizedCode,
            'name' => $trimmedName,
            'description' => trim($this->description) !== '' ? trim($this->description) : null,
            'billing_cycle' => $this->billingCycle,
            'pricing_model' => $this->pricingModel,
            'duration_months' => $durationMonths,
            'price_pkr' => $this->pricePkr,
            'per_student_rate_pkr' => $this->pricingModel === 'base_plus_student' ? $this->slab1Rate : $this->perStudentRatePkr,
            'student_slabs_json' => $studentSlabs,
            'included_campuses' => max(1, $this->includedCampuses),
            'extra_campus_rate_pkr' => max(0, $this->extraCampusRatePkr),
            'unlimited_campuses' => $this->unlimitedCampuses,
            'unlimited_students' => $this->unlimitedStudents,
            'promo_badge' => trim($this->promoBadge) !== '' ? trim($this->promoBadge) : null,
            'promo_price_pkr' => $this->promoPricePkr !== null && $this->promoPricePkr >= 0 ? $this->promoPricePkr : null,
            'discount_percentage' => max(0, min(100, $this->discountPercentage)),
            'max_branches' => $this->maxBranches,
            'max_students' => $this->maxStudents,
            'max_staff' => $this->maxStaff,
        ];

        try {
            if ($this->editingPlanId) {
                $plan = SubscriptionPlan::findOrFail($this->editingPlanId);
                $plan->update($payload);
                $this->resetForm();
                $this->successMessage = 'Subscription plan updated successfully!';
                return;
            }

            SubscriptionPlan::create(array_merge($payload, [
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                ],
                'is_active' => true,
            ]));

            $this->resetForm();
            $this->successMessage = 'Subscription plan created successfully!';
        } catch (\Throwable $e) {
            Log::error('Failed to save subscription plan.', [
                'plan_id' => $this->editingPlanId,
                'code' => $normalizedCode,
                'exception' => $e->getMessage(),
            ]);
            $this->errorMessage = 'Failed to save plan. Please verify the code is unique and values are valid.';
        }
    }

    public function toggleActive(string $planId): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $plan = SubscriptionPlan::findOrFail($planId);
        $plan->is_active = !$plan->is_active;
        $plan->save();

        $this->successMessage = $plan->is_active
            ? "Plan '{$plan->name}' is now visible."
            : "Plan '{$plan->name}' is now hidden from pricing and new assignments.";
    }

    public function deletePlan(string $planId): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $plan = SubscriptionPlan::withCount('subscriptions')->findOrFail($planId);
        if ($plan->subscriptions_count > 0) {
            $this->errorMessage = 'Cannot delete a plan currently assigned to institutes. Hide/deactivate it instead.';
            return;
        }

        $name = $plan->name;
        $plan->delete();

        if ($this->editingPlanId === $planId) {
            $this->resetForm();
        }

        $this->successMessage = "Plan '{$name}' deleted successfully.";
    }

    protected function resetForm(): void
    {
        $this->editingPlanId = null;
        $this->code = '';
        $this->name = '';
        $this->description = '';
        $this->billingCycle = 'monthly';
        $this->pricingModel = 'flat_overage';
        $this->pricePkr = 15000.00;
        $this->perStudentRatePkr = 0.00;
        $this->includedCampuses = 1;
        $this->extraCampusRatePkr = 0.00;
        $this->unlimitedCampuses = false;
        $this->unlimitedStudents = false;
        $this->slab1Rate = 40.00;
        $this->slab2Rate = 30.00;
        $this->slab3Rate = 25.00;
        $this->slab4Rate = 20.00;
        $this->promoBadge = '';
        $this->promoPricePkr = null;
        $this->discountPercentage = 0.00;
        $this->maxBranches = 1;
        $this->maxStudents = 250;
        $this->maxStaff = 30;
    }

    public function render()
    {
        return view('livewire.super-admin.subscription-plan-manager', [
            'plans' => SubscriptionPlan::withCount('subscriptions')
                ->orderBy('sort_order')
                ->orderBy('price_pkr')
                ->get(),
        ]);
    }
}
