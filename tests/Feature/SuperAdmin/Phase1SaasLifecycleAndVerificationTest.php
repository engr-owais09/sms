<?php

namespace Tests\Feature\SuperAdmin;

use App\Core\Tenancy\PostgresTenantContext;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Institute\Livewire\TenantBillingPortal;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\Onboarding\Livewire\OnboardingWizard;
use App\Modules\SuperAdmin\Livewire\TenantBillingConsole;
use App\Modules\SuperAdmin\Models\SubscriptionInvoice;
use App\Modules\SuperAdmin\Models\SubscriptionPaymentSubmission;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Models\TenantSubscription;
use App\Modules\SuperAdmin\Services\SubscriptionBillingService;
use App\Modules\SuperAdmin\Services\SubscriptionPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase1SaasLifecycleAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $admin = User::factory()->create([
            'name' => 'Platform Super Admin',
            'email' => 'platform.sa@educore.test',
            'is_super_admin' => true,
        ]);

        $perm = Permission::firstOrCreate(['name' => 'platform.manage_tenants', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'tenant_id' => null]);
        $role->syncPermissions([$perm]);
        setPermissionsTeamId(null);
        $admin->assignRole($role);

        return $admin;
    }

    public function test_onboarding_selects_plan_with_trial_sandbox_caps_and_anti_abuse_guards(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        RateLimiter::clear('onboarding:ip:127.0.0.1');

        // 1. Honeypot blocks automated submission
        Livewire::test(OnboardingWizard::class)
            ->set('type', 'school')
            ->set('selectedPlanCode', 'flex_3year')
            ->set('activationMode', 'trial')
            ->set('websiteUrl', 'http://spam-bot.example')
            ->call('nextStep')
            ->set('name', 'Bot School')
            ->set('slug', 'bot-school')
            ->set('email', 'bot@school.test')
            ->set('phone', '03001112222')
            ->set('city', 'Lahore')
            ->set('ownerPassword', 'StrongPass123!')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->assertSet('currentStep', 8)
            ->assertSee('Automated submission blocked.');

        $this->assertNull(Tenant::where('slug', 'bot-school')->first());

        // 2. Legitimate trial signup gets selected plan + sandbox limits (1 branch, max 50 students)
        Livewire::test(OnboardingWizard::class)
            ->set('type', 'hybrid')
            ->set('selectedPlanCode', 'flex_3year')
            ->set('activationMode', 'trial')
            ->call('nextStep')
            ->set('name', 'Crescent Hybrid Academy')
            ->set('slug', 'crescent-hybrid')
            ->set('email', 'owner@crescent.test')
            ->set('phone', '03009998888')
            ->set('city', 'Lahore')
            ->set('ownerPassword', 'Crescent#2026')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->assertSet('currentStep', 9);

        $tenant = Tenant::where('slug', 'crescent-hybrid')->firstOrFail();
        $this->assertEquals('trial', $tenant->status);

        $sub = TenantSubscription::withoutGlobalScopes()->with('plan')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertEquals('flex_3year', $sub->plan->code);
        $this->assertEquals('trial', $sub->status);
        $this->assertEquals(1, $sub->custom_max_branches);
        $this->assertEquals(50, $sub->custom_max_students);

        // 3. Duplicate owner email is blocked on Step 2
        Livewire::test(OnboardingWizard::class)
            ->set('type', 'school')
            ->set('selectedPlanCode', 'flex_monthly')
            ->set('activationMode', 'trial')
            ->call('nextStep')
            ->set('name', 'Another School')
            ->set('slug', 'another-school')
            ->set('email', 'owner@crescent.test')
            ->set('phone', '03009997777')
            ->set('city', 'Karachi')
            ->set('ownerPassword', 'StrongPass123!')
            ->call('nextStep')
            ->assertHasErrors(['email']);

        // 4. Rate limiter blocks after max attempts per hour
        config(['app.onboarding_max_per_hour' => 1]);
        Livewire::test(OnboardingWizard::class)
            ->set('type', 'school')
            ->set('selectedPlanCode', 'flex_monthly')
            ->set('activationMode', 'trial')
            ->call('nextStep')
            ->set('name', 'Flood School')
            ->set('slug', 'flood-school')
            ->set('email', 'flood@school.test')
            ->set('phone', '03005554444')
            ->set('city', 'Multan')
            ->set('ownerPassword', 'StrongPass123!')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->call('nextStep')
            ->assertSet('currentStep', 8)
            ->assertSee('Too many institute registration attempts');

        $this->assertNull(Tenant::where('slug', 'flood-school')->first());
    }

    public function test_paid_onboarding_verification_queue_grace_period_and_scheduler(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        RateLimiter::clear('onboarding:ip:127.0.0.1');
        $admin = $this->createSuperAdmin();

        // Paid activation creates pending_verification tenant, invoice & submission
        $provisioned = (new TenantProvisioningService())->provision([
            'name' => 'Allied Model School',
            'slug' => 'allied-model',
            'type' => 'school',
            'city' => 'Islamabad',
            'owner_name' => 'Allied Owner',
            'owner_email' => 'owner@allied.test',
            'owner_password' => 'AlliedPass#2026',
            'plan_code' => 'flex_yearly',
            'activation_mode' => 'paid',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'HBL-99887766',
        ]);

        $tenant = $provisioned['tenant'];
        $sub = $provisioned['subscription'];
        $this->assertEquals('pending_verification', $tenant->status);
        $this->assertEquals('pending_verification', $sub->status);

        $submission = SubscriptionPaymentSubmission::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertEquals('pending', $submission->status);
        $this->assertEquals('HBL-99887766', $submission->transaction_reference);

        // Super Admin dashboard shows pending verification alert, plan filter & dynamic URL (no hardcoded educore.test:8000)
        $dash = $this->actingAs($admin)->get('http://127.0.0.1/super-admin?plan=flex_yearly');
        $dash->assertOk();
        $dash->assertSee('Allied Model School');
        $dash->assertSee('1 payment proof(s) awaiting verification');
        $dash->assertDontSee('educore.test:8000');

        // Super Admin approves submission via TenantBillingConsole
        $this->actingAs($admin);
        Livewire::test(TenantBillingConsole::class)
            ->assertSee('HBL-99887766')
            ->call('approveSubmission', $submission->id)
            ->assertSee('verified');

        $this->assertEquals('approved', $submission->fresh()->status);
        $this->assertEquals('active', $sub->fresh()->status);
        $this->assertEquals('active', $tenant->fresh()->status);

        // Super Admin grants custom grace period (+10 days) and scheduler respects grace_until
        $sub->fresh()->update([
            'status' => 'past_due',
            'current_period_end' => now()->subDays(2)->toDateString(),
            'updated_at' => now()->subDays(20),
        ]);

        Livewire::test(TenantBillingConsole::class)
            ->call('openGraceForm', $sub->id)
            ->set('graceDays', 10)
            ->set('graceReason', 'Cheque under clearing')
            ->call('applyGracePeriod')
            ->assertSee('Grace period extended');

        $this->assertTrue($sub->fresh()->isInGracePeriod());

        $this->artisan('educore:process-subscriptions', ['--grace-days' => 7])->assertSuccessful();
        $this->assertEquals('past_due', $sub->fresh()->status);
        $this->assertNotEquals('suspended', $tenant->fresh()->status);

        // Once grace_until passes, scheduler suspends the tenant cleanly
        $sub->fresh()->update(['grace_until' => now()->subHour()]);
        $this->artisan('educore:process-subscriptions', ['--grace-days' => 7])->assertSuccessful();
        $this->assertEquals('suspended', $sub->fresh()->status);
        $this->assertEquals('suspended', $tenant->fresh()->status);

        // Platform Audit Logs page renders recorded events
        $audit = $this->actingAs($admin)->get('http://127.0.0.1/super-admin/audit-logs');
        $audit->assertOk();
        $audit->assertSee('grace period granted');
        $audit->assertSee('payment submission approved');
    }

    public function test_tenant_billing_portal_proof_upload_rbac_and_cross_tenant_isolation(): void
    {
        Storage::fake('local');
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();

        $a = (new TenantProvisioningService())->provision([
            'name' => 'Alpha College',
            'slug' => 'alpha-col',
            'type' => 'school',
            'city' => 'Lahore',
            'owner_name' => 'Alpha Owner',
            'owner_email' => 'owner@alpha-col.test',
            'owner_password' => 'AlphaPass#2026',
            'plan_code' => 'flex_monthly',
            'activation_mode' => 'trial',
        ]);
        $b = (new TenantProvisioningService())->provision([
            'name' => 'Beta College',
            'slug' => 'beta-col',
            'type' => 'school',
            'city' => 'Karachi',
            'owner_name' => 'Beta Owner',
            'owner_email' => 'owner@beta-col.test',
            'owner_password' => 'BetaPass#2026',
            'plan_code' => 'flex_monthly',
            'activation_mode' => 'paid',
            'payment_method' => 'easypaisa',
            'payment_reference' => 'EP-111222',
        ]);

        $billing = new SubscriptionBillingService();
        $invA = $billing->generateInvoice($a['subscription']);
        $invB = SubscriptionInvoice::where('tenant_id', $b['tenant']->id)->firstOrFail();

        // Owner A sees billing portal & trial banner on dashboard
        app(TenantContext::class)->setTenant($a['tenant']);
        PostgresTenantContext::set($a['tenant']->id);
        setPermissionsTeamId($a['tenant']->id);

        $dash = $this->actingAs($a['owner'])->get("http://{$a['tenant']->slug}.localhost/");
        $dash->assertOk();
        $dash->assertSee('Free Trial Active');

        $page = $this->actingAs($a['owner'])->get("http://{$a['tenant']->slug}.localhost/settings/billing");
        $page->assertOk();
        $page->assertSee('Subscription &amp; Billing', false);

        // Owner A submits payment proof slip
        app(TenantContext::class)->setTenant($a['tenant']);
        PostgresTenantContext::set($a['tenant']->id);
        setPermissionsTeamId($a['tenant']->id);
        $this->actingAs($a['owner']);

        $file = UploadedFile::fake()->create('deposit-slip.pdf', 120, 'application/pdf');
        Livewire::test(TenantBillingPortal::class)
            ->set('selectedInvoiceId', $invA->id)
            ->set('paymentMethod', 'jazzcash')
            ->set('transactionReference', 'JC-55443322')
            ->set('proofFile', $file)
            ->call('submitProof')
            ->assertSee('submitted');

        $subm = SubscriptionPaymentSubmission::where('transaction_reference', 'JC-55443322')->firstOrFail();
        $this->assertNotNull($subm->proof_path);
        Storage::disk('local')->assertExists($subm->proof_path);

        // Cross-tenant isolation: Owner A cannot submit proof against Tenant B's invoice
        Livewire::test(TenantBillingPortal::class)
            ->set('selectedInvoiceId', $invB->id)
            ->set('paymentMethod', 'bank_transfer')
            ->set('transactionReference', 'STEAL-9999')
            ->call('submitProof')
            ->assertNotFound();

        // RBAC: Teacher without institute.edit_settings gets 403
        $teacher = User::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'name' => 'Alpha Teacher',
            'email' => 'teacher@alpha-col.test',
            'password' => Hash::make('StrongPass123!'),
            'status' => 'active',
        ]);
        $perm = Permission::firstOrCreate(['name' => 'students.view', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web', 'tenant_id' => $a['tenant']->id]);
        $role->syncPermissions([$perm]);
        $teacher->assignRole($role);

        $this->actingAs($teacher)
            ->get("http://{$a['tenant']->slug}.localhost/settings/billing")
            ->assertForbidden();
    }
}
