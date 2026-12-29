<?php

namespace App\Modules\Onboarding\Livewire;

use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class OnboardingWizard extends Component
{
    public int $currentStep = 1;
    public int $totalSteps = 9;

    // Step 1: Institute Type, Plan & Activation Mode
    public string $type = 'school';
    public string $selectedPlanCode = '';
    public string $activationMode = 'trial'; // 'trial' or 'paid'
    public string $paymentMethod = 'bank_transfer';
    public string $paymentReference = '';

    // Anti-abuse honeypot & alert
    public string $websiteUrl = '';
    public ?string $antiAbuseError = null;

    // Step 2: Institute Legal Info & Owner Credentials
    public string $name = '';
    public string $slug = '';
    public string $registrationNo = '';
    public string $email = '';
    public string $phone = '';
    public string $city = 'Karachi';
    public string $ownerPassword = '';

    // Step 3: Branding & Locale
    public string $brandColor = '#1e40af';
    public string $defaultLocale = 'en';

    // Step 4: Primary Branch / Campus
    public string $branchName = 'Main Campus';
    public string $branchAddress = '';

    // Step 5: Academic Calendar
    public string $sessionName = 'Academic Session 2026-2027';
    public string $startDate = '2026-08-01';
    public string $endDate = '2027-05-31';
    public string $workingDays = 'mon_to_sat';

    // Step 6: Cohorts & Starter Templates
    public array $selectedTemplates = [];

    // Step 7: Fee Configuration
    public int $feeDueDay = 10;
    public string $lateFeeType = 'fixed';
    public float $lateFeeAmount = 500.00;

    // Step 8: Staff Invitations
    public string $principalName = '';
    public string $principalEmail = '';
    public string $cashierName = '';
    public string $cashierEmail = '';

    // Step 9: Launch & Completion
    public ?string $workspaceUrl = null;
    public ?string $createdTenantId = null;

    protected function rules(): array
    {
        return match ($this->currentStep) {
            1 => [
                'type' => 'required|in:school,academy,hybrid,both',
                'selectedPlanCode' => 'nullable|string|max:40',
                'activationMode' => 'required|in:trial,paid',
                'paymentMethod' => 'required_if:activationMode,paid|in:bank_transfer,1bill,jazzcash,easypaisa,card',
                'paymentReference' => 'required_if:activationMode,paid|nullable|string|min:4|max:100',
            ],
            2 => [
                'name' => 'required|string|min:3|max:100',
                'slug' => [
                    'required',
                    'string',
                    'alpha_dash',
                    Rule::unique('tenants', 'slug')->ignore($this->createdTenantId),
                ],
                'email' => [
                    'required',
                    'email',
                    $this->createdTenantId
                        ? Rule::unique('users', 'email')->where(fn ($q) => $q->where('tenant_id', '!=', $this->createdTenantId))
                        : Rule::unique('users', 'email'),
                ],
                'phone' => 'required|string|min:10',
                'city' => 'required|string|max:100',
                'ownerPassword' => 'required|string|min:8',
            ],
            3 => [
                'brandColor' => 'required|string',
                'defaultLocale' => 'required|in:en,ur',
            ],
            4 => [
                'branchName' => 'required|string|min:3',
                'branchAddress' => 'nullable|string',
            ],
            5 => [
                'sessionName' => 'required|string|min:3',
                'startDate' => 'required|date',
                'endDate' => 'required|date|after:startDate',
            ],
            6 => ['selectedTemplates' => 'nullable|array'],
            7 => [
                'feeDueDay' => 'required|integer|between:1,28',
                'lateFeeAmount' => 'required|numeric|min:0',
            ],
            8 => [
                'principalName' => 'nullable|required_with:principalEmail|string|min:2|max:100',
                'principalEmail' => 'nullable|email|different:email',
                'cashierName' => 'nullable|required_with:cashierEmail|string|min:2|max:100',
                'cashierEmail' => 'nullable|email|different:email|different:principalEmail',
            ],
            default => [],
        };
    }

    public function mount(): void
    {
        $this->setDefaultTemplates();

        $activePlans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price_pkr')
            ->get();

        $requestedPlan = (string) request()->query('plan', '');
        if ($requestedPlan !== '' && $activePlans->contains('code', $requestedPlan)) {
            $this->selectedPlanCode = $requestedPlan;
        } elseif ($activePlans->isNotEmpty()) {
            $this->selectedPlanCode = (string) $activePlans->first()->code;
        } else {
            $this->selectedPlanCode = 'growth';
        }
    }

    public function updatedType(): void
    {
        $this->setDefaultTemplates();
    }

    public function updatedName(): void
    {
        if (empty($this->slug)) {
            $this->slug = Str::slug($this->name);
        }
    }

    protected function setDefaultTemplates(): void
    {
        $schoolTemplates = [
            'Primary Section (Grades 1 to 5)',
            'Middle Section (Grades 6 to 8)',
            'Matriculation (Grades 9 & 10)',
            'Cambridge O-Levels (Years 1 to 3)',
        ];

        $academyTemplates = [
            'MDCAT Comprehensive Test Prep',
            'ECAT Engineering Entry Test',
            'FSc / Intermediate Evening Coaching',
            'IELTS & Spoken English Fluency',
        ];

        if ($this->type === 'school') {
            $this->selectedTemplates = $schoolTemplates;
        } elseif ($this->type === 'academy') {
            $this->selectedTemplates = $academyTemplates;
        } else {
            $this->selectedTemplates = [
                'Matriculation (Grades 9 & 10)',
                'Cambridge O-Levels (Years 1 to 3)',
                'MDCAT Comprehensive Test Prep',
                'ECAT Engineering Entry Test',
            ];
        }
    }

    public function nextStep(): void
    {
        $this->antiAbuseError = null;
        $this->validate();

        if ($this->currentStep === 8) {
            $created = $this->completeOnboarding();
            if ($created) {
                $this->currentStep = 9;
            }
        } elseif ($this->currentStep < $this->totalSteps) {
            $this->currentStep++;
        }
    }

    public function previousStep(): void
    {
        $this->antiAbuseError = null;
        if ($this->currentStep > 1) {
            $this->currentStep--;
        }
    }

    public function completeOnboarding(): bool
    {
        $isSuperAdmin = auth()->check() && auth()->user()->isSuperAdmin();

        if (!$isSuperAdmin && !config('app.allow_self_signup', true)) {
            $this->antiAbuseError = 'Self-service registration is currently closed. Please contact platform support.';
            return false;
        }

        if (trim($this->websiteUrl) !== '') {
            $this->antiAbuseError = 'Automated submission blocked.';
            return false;
        }

        if (!$isSuperAdmin) {
            $key = 'onboarding:ip:' . (request()->ip() ?: 'cli');
            $maxPerHour = max(1, (int) config('app.onboarding_max_per_hour', 5));

            if (RateLimiter::tooManyAttempts($key, $maxPerHour)) {
                $this->antiAbuseError = 'Too many institute registration attempts from your network. Please wait and try again later.';
                return false;
            }

            RateLimiter::hit($key, 3600);
        }

        $provisioningService = app(TenantProvisioningService::class);
        $normalizedType = $this->type === 'both' ? 'hybrid' : $this->type;

        $result = $provisioningService->provision([
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $normalizedType,
            'default_locale' => $this->defaultLocale,
            'brand_color' => $this->brandColor,
            'owner_name' => $this->name . ' Admin',
            'owner_email' => $this->email,
            'owner_password' => $this->ownerPassword,
            'owner_phone' => $this->phone,
            'branch_name' => $this->branchName,
            'city' => $this->city,
            'address' => $this->branchAddress,
            'registration_no' => $this->registrationNo,
            'session_name' => $this->sessionName,
            'session_start' => $this->startDate,
            'session_end' => $this->endDate,
            'working_days' => $this->workingDays,
            'selected_templates' => $this->selectedTemplates,
            'fee_due_day' => $this->feeDueDay,
            'late_fee_type' => $this->lateFeeType,
            'late_fee_amount' => $this->lateFeeAmount,
            'principal_name' => $this->principalName ?: null,
            'principal_email' => $this->principalEmail ?: null,
            'cashier_name' => $this->cashierName ?: null,
            'cashier_email' => $this->cashierEmail ?: null,
            'plan_code' => $this->selectedPlanCode ?: 'growth',
            'activation_mode' => $this->activationMode,
            'payment_method' => $this->activationMode === 'paid' ? $this->paymentMethod : null,
            'payment_reference' => $this->activationMode === 'paid' ? trim($this->paymentReference) : null,
            'seed_financial_defaults' => true,
            'onboarding_step' => 9,
            'onboarding_completed' => true,
        ]);

        $tenant = $result['tenant'];
        $this->createdTenantId = $tenant->id;

        $scheme = request()->getScheme();
        $baseDomain = config('app.base_domain', 'educore.test');
        $port = request()->getPort();
        $portSuffix = ($port && !in_array((int) $port, [80, 443], true)) ? ":{$port}" : '';
        $this->workspaceUrl = "{$scheme}://{$tenant->slug}.{$baseDomain}{$portSuffix}";

        return true;
    }

    public function render()
    {
        return view('livewire.onboarding-wizard', [
            'isRtl' => $this->defaultLocale === 'ur',
            'plans' => SubscriptionPlan::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('price_pkr')
                ->get(),
            'baseDomain' => config('app.base_domain', 'educore.test'),
        ]);
    }
}
