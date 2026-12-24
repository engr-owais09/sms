<?php

namespace App\Modules\SuperAdmin\Livewire;

use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Services\SubscriptionPlanService;
use Livewire\Component;

class SubscriptionPlanManager extends Component
{
    public string $code = '';
    public string $name = '';
    public string $billingCycle = 'monthly';
    public string $pricingModel = 'flat_overage';
    public float $pricePkr = 15000.00;
    public float $perStudentRatePkr = 0.00;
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
        (new SubscriptionPlanService())->seedDefaultPlans();
        $this->successMessage = 'Default SaaS plans seeded successfully!';
    }

    public function seedFlexibleCatalog(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $this->successMessage = 'Flexible per-student and multi-year promotional plans seeded successfully!';
    }

    public function createPlan(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        if (!$this->code || !$this->name) {
            $this->errorMessage = 'Plan Code and Name are required.';
            return;
        }

        $durationMonths = match ($this->billingCycle) {
            'triennial' => 36,
            'biennial' => 24,
            'yearly' => 12,
            default => 1,
        };

        try {
            SubscriptionPlan::create([
                'code' => strtolower(trim($this->code)),
                'name' => trim($this->name),
                'billing_cycle' => $this->billingCycle,
                'pricing_model' => $this->pricingModel,
                'duration_months' => $durationMonths,
                'price_pkr' => $this->pricePkr,
                'per_student_rate_pkr' => $this->perStudentRatePkr,
                'promo_badge' => trim($this->promoBadge) !== '' ? trim($this->promoBadge) : null,
                'promo_price_pkr' => $this->promoPricePkr !== null && $this->promoPricePkr >= 0 ? $this->promoPricePkr : null,
                'discount_percentage' => max(0, min(100, $this->discountPercentage)),
                'max_branches' => $this->maxBranches,
                'max_students' => $this->maxStudents,
                'max_staff' => $this->maxStaff,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                ],
                'is_active' => true,
            ]);

            $this->code = '';
            $this->name = '';
            $this->promoBadge = '';
            $this->promoPricePkr = null;
            $this->discountPercentage = 0.00;
            $this->successMessage = 'Subscription plan created successfully!';
        } catch (\Throwable $e) {
            $this->errorMessage = 'Failed to create plan. Please verify the code is unique and values are valid.';
        }
    }

    public function render()
    {
        return view('livewire.super-admin.subscription-plan-manager', [
            'plans' => SubscriptionPlan::orderBy('sort_order')->orderBy('price_pkr')->get(),
        ]);
    }
}
