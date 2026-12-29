<?php

namespace Tests\Feature\SuperAdmin;

use App\Core\Tenancy\PostgresTenantContext;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Institute\Livewire\TenantBillingPortal;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\Student\Models\Student;
use App\Modules\SuperAdmin\Exceptions\QuotaExceededException;
use App\Modules\SuperAdmin\Livewire\TenantBillingConsole;
use App\Modules\SuperAdmin\Models\SubscriptionInvoice;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Models\TenantMonthlyUsageSnapshot;
use App\Modules\SuperAdmin\Services\QuotaEnforcementService;
use App\Modules\SuperAdmin\Services\SubscriptionBillingService;
use App\Modules\SuperAdmin\Services\SubscriptionPlanService;
use App\Modules\SuperAdmin\Services\UsageMeteringService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SplitBillingAndProgressiveSlabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_progressive_student_slabs_are_exact_and_strictly_monotonic(): void
    {
        $metering = new UsageMeteringService();

        $this->assertSame(0.00, $metering->calculateProgressiveStudentRent(0)['total_pkr']);
        $this->assertSame(4000.00, $metering->calculateProgressiveStudentRent(100)['total_pkr']);
        $this->assertSame(8000.00, $metering->calculateProgressiveStudentRent(200)['total_pkr']);

        // Crucial non-cliff check: 201 students = (200 * 40) + (1 * 30) = 8,030 (NEVER 6,030)
        $r201 = $metering->calculateProgressiveStudentRent(201);
        $this->assertSame(8030.00, $r201['total_pkr']);
        $this->assertCount(2, $r201['lines']);
        $this->assertSame(200, $r201['lines'][0]['students']);
        $this->assertSame(1, $r201['lines'][1]['students']);

        $this->assertSame(11000.00, $metering->calculateProgressiveStudentRent(300)['total_pkr']);
        $this->assertSame(17000.00, $metering->calculateProgressiveStudentRent(500)['total_pkr']);
        $this->assertSame(17025.00, $metering->calculateProgressiveStudentRent(501)['total_pkr']);
        $this->assertSame(29500.00, $metering->calculateProgressiveStudentRent(1000)['total_pkr']);
        $this->assertSame(29520.00, $metering->calculateProgressiveStudentRent(1001)['total_pkr']);

        // Campus add-on Option 2A math
        $this->assertSame(0.00, $metering->calculateCampusAddon(1, 1, 1000.00)['total_pkr']);
        $c3 = $metering->calculateCampusAddon(3, 1, 1000.00);
        $this->assertSame(2, $c3['extra_campuses']);
        $this->assertSame(2000.00, $c3['total_pkr']);
    }

    public function test_split_billing_mid_year_growth_and_term_expiry_preservation(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $flexYearly = SubscriptionPlan::where('code', 'flex_yearly')->firstOrFail();

        $admin = User::factory()->create(['is_super_admin' => true]);
        $tenant = Tenant::create([
            'name' => 'Growth Grammar',
            'slug' => 'growth-grammar',
            'type' => 'school',
            'status' => 'active',
        ]);
        PostgresTenantContext::set($tenant->id);
        $mainBranch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Campus',
            'code' => 'GG-1',
            'city' => 'Lahore',
            'is_main' => true,
            'status' => 'active',
        ]);

        $billing = new SubscriptionBillingService();
        $sub = $billing->subscribeTenant($tenant, $flexYearly, false, 14, $admin);
        $originalEnd = $sub->current_period_end->toDateString();

        // Month 1 base term invoice (PKR 24,000 only)
        $baseInv = $billing->generateInvoice($sub);
        $this->assertEquals('base_term', $baseInv->invoice_type);
        $this->assertEquals(24000.00, (float) $baseInv->total_amount_pkr);

        // Admit 5 students in Month 1
        for ($i = 1; $i <= 5; $i++) {
            Student::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $mainBranch->id,
                'admission_number' => "GG-M1-{$i}",
                'first_name' => "M1Stu{$i}",
                'last_name' => 'Test',
                'date_of_birth' => '2012-01-01',
                'admission_date' => '2026-01-01',
                'status' => 'active',
            ]);
        }

        // Same start date can hold BOTH base_term AND monthly_usage invoices!
        $month1 = Carbon::now()->startOfMonth();
        $u1 = $billing->generateMonthlyUsageInvoice($sub, $month1);
        $this->assertNotNull($u1);
        $this->assertEquals('monthly_usage', $u1->invoice_type);
        $this->assertEquals(200.00, (float) $u1->overage_amount_pkr); // 5 * 40
        $this->assertEquals(0.00, (float) $u1->campus_addon_amount_pkr); // 1 included campus
        $this->assertEquals(200.00, (float) $u1->total_amount_pkr);

        // Simulate approving a monthly_usage proof -> must NOT shorten or shift the 1-Year term expiry
        $subm = $billing->submitPaymentProof($tenant, $u1, 'bank_transfer', 'USG-REF-111', 200.00, null, null, $admin);
        $billing->approvePaymentSubmission($subm, $admin);
        $this->assertEquals($originalEnd, $sub->fresh()->current_period_end->toDateString());

        // Month 2: school adds 5 more students (total 10) + 1 extra campus (total 2)
        $branch2 = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Boys Campus',
            'code' => 'GG-2',
            'city' => 'Lahore',
            'is_main' => false,
            'status' => 'active',
        ]);
        for ($i = 6; $i <= 10; $i++) {
            Student::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch2->id,
                'admission_number' => "GG-M2-{$i}",
                'first_name' => "M2Stu{$i}",
                'last_name' => 'Test',
                'date_of_birth' => '2012-01-01',
                'admission_date' => '2026-02-01',
                'status' => 'active',
            ]);
        }

        $month2 = Carbon::now()->copy()->addMonthNoOverflow()->startOfMonth();
        $u2 = $billing->generateMonthlyUsageInvoice($sub, $month2);
        $this->assertEquals(10, $u2->active_student_count);
        $this->assertEquals(1, $u2->extra_campus_count);
        $this->assertEquals(400.00, (float) $u2->overage_amount_pkr); // 10 * 40
        $this->assertEquals(1000.00, (float) $u2->campus_addon_amount_pkr); // 1 extra campus * 1,000
        $this->assertEquals(1400.00, (float) $u2->total_amount_pkr);
    }

    public function test_peak_monthly_active_count_blocks_month_end_deactivation_gaming(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $plan = SubscriptionPlan::where('code', 'flex_yearly')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Peak Guard School',
            'slug' => 'peak-guard',
            'type' => 'school',
            'status' => 'active',
        ]);
        PostgresTenantContext::set($tenant->id);
        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main',
            'code' => 'PG-1',
            'city' => 'Karachi',
            'is_main' => true,
            'status' => 'active',
        ]);

        $billing = new SubscriptionBillingService();
        $sub = $billing->subscribeTenant($tenant, $plan);

        $students = [];
        for ($i = 1; $i <= 10; $i++) {
            $students[] = Student::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'admission_number' => "PG-{$i}",
                'first_name' => "Stu{$i}",
                'last_name' => 'Peak',
                'date_of_birth' => '2012-01-01',
                'admission_date' => '2026-01-01',
                'status' => 'active',
            ]);
        }

        // Verify peak snapshot captured 10 active students
        $snapshot = TenantMonthlyUsageSnapshot::where('tenant_id', $tenant->id)
            ->where('billing_month', now()->format('Y-m'))
            ->firstOrFail();
        $this->assertSame(10, (int) $snapshot->peak_active_students);

        // School deactivates 7 students before month-end to try lowering the bill
        for ($i = 0; $i < 7; $i++) {
            $students[$i]->update(['status' => 'withdrawn']);
        }

        $usageInv = $billing->generateMonthlyUsageInvoice($sub, now());
        $this->assertEquals(10, $usageInv->active_student_count);
        $this->assertEquals(400.00, (float) $usageInv->overage_amount_pkr);
    }

    public function test_unlimited_paid_quotas_vs_trial_sandbox_caps(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $provisioned = (new TenantProvisioningService())->provision([
            'name' => 'Trial To Paid Campus',
            'slug' => 'trial-to-paid',
            'type' => 'school',
            'city' => 'Islamabad',
            'owner_name' => 'Owner Test',
            'owner_email' => 'owner@trialtopaid.test',
            'owner_password' => 'StrongPass123!',
            'plan_code' => 'flex_yearly',
            'activation_mode' => 'trial',
        ]);

        $tenant = $provisioned['tenant'];
        $sub = $provisioned['subscription'];
        $quota = new QuotaEnforcementService();

        // Trial MUST still block 2nd campus (sandbox cap = 1 campus / 50 students)
        $this->assertFalse($sub->hasUnlimitedBranches());
        $this->assertFalse($sub->hasUnlimitedStudents());
        $this->expectException(QuotaExceededException::class);
        $quota->assertCanCreateBranch($tenant);
    }

    public function test_paid_approval_unlocks_unlimited_campuses_and_usage_command_is_idempotent(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $admin = User::factory()->create(['is_super_admin' => true]);
        $perm = Permission::firstOrCreate(['name' => 'platform.manage_tenants', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'tenant_id' => null]);
        $role->syncPermissions([$perm]);
        setPermissionsTeamId(null);
        $admin->assignRole($role);

        $provisioned = (new TenantProvisioningService())->provision([
            'name' => 'Unlimited Network',
            'slug' => 'unlim-net',
            'type' => 'school',
            'city' => 'Lahore',
            'owner_name' => 'Network Owner',
            'owner_email' => 'owner@unlim-net.test',
            'owner_password' => 'StrongPass123!',
            'plan_code' => 'flex_3year',
            'activation_mode' => 'paid',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'UNLIM-9900',
        ]);

        $tenant = $provisioned['tenant'];
        $sub = $provisioned['subscription'];
        $baseInv = SubscriptionInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $subm = $baseInv->submissions()->firstOrFail();

        app(SubscriptionBillingService::class)->approvePaymentSubmission($subm, $admin);
        $sub->refresh();

        $this->assertTrue($sub->hasUnlimitedBranches());
        $this->assertTrue($sub->hasUnlimitedStudents());

        // Creating multiple campuses works freely with no hard cap
        $b2 = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Campus 2', 'code' => 'UN-2', 'city' => 'Lahore', 'status' => 'active']);
        Branch::create(['tenant_id' => $tenant->id, 'name' => 'Campus 3', 'code' => 'UN-3', 'city' => 'Lahore', 'status' => 'active']);
        $this->assertNotNull($b2->id);

        // Scheduler command generates monthly usage invoice idempotently
        $month = now()->format('Y-m');
        $this->artisan('educore:process-subscriptions', [
            '--generate-usage' => true,
            '--usage-month' => $month,
        ])->assertSuccessful();

        $usageCount1 = SubscriptionInvoice::where('tenant_id', $tenant->id)->where('invoice_type', 'monthly_usage')->count();
        $this->assertSame(1, $usageCount1);

        // Re-running command produces zero duplicates
        $this->artisan('educore:process-subscriptions', [
            '--generate-usage' => true,
            '--usage-month' => $month,
        ])->assertSuccessful();

        $usageCount2 = SubscriptionInvoice::where('tenant_id', $tenant->id)->where('invoice_type', 'monthly_usage')->count();
        $this->assertSame(1, $usageCount2);

        // Verify Tenant Billing Portal displays Unlimited & Live Usage Meter
        app(TenantContext::class)->setTenant($tenant);
        PostgresTenantContext::set($tenant->id);
        setPermissionsTeamId($tenant->id);
        $this->actingAs($provisioned['owner']);

        Livewire::test(TenantBillingPortal::class)
            ->assertSee('Unlimited')
            ->assertSee('Current Month Live Usage')
            ->assertSee('Monthly Usage')
            ->assertSee('2,000.00'); // 2 extra campuses * PKR 1,000

        // Verify Super Admin Billing Console usage runner button works
        $this->actingAs($admin);
        Livewire::test(TenantBillingConsole::class)
            ->set('usageMonth', now()->copy()->addMonthNoOverflow()->format('Y-m'))
            ->call('runMonthlyUsageBilling')
            ->assertSee('generated 1 monthly usage invoice(s)');
    }

    public function test_tenant_monthly_usage_snapshots_table_enforces_postgres_rls(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('RLS audit requires PostgreSQL.');
        }

        $record = DB::selectOne("
            SELECT c.relrowsecurity as enabled, c.relforcerowsecurity as forced
            FROM pg_class c
            JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = 'public' AND c.relname = 'tenant_monthly_usage_snapshots'
        ");
        $this->assertNotNull($record);
        $this->assertTrue((bool) $record->enabled);
        $this->assertTrue((bool) $record->forced);

        $tenantA = Tenant::create(['name' => 'Snap A', 'slug' => 'snap-a', 'type' => 'school', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Snap B', 'slug' => 'snap-b', 'type' => 'school', 'status' => 'active']);

        $snapA = TenantMonthlyUsageSnapshot::create([
            'tenant_id' => $tenantA->id,
            'billing_month' => '2026-12',
            'peak_active_students' => 15,
            'peak_active_campuses' => 1,
        ]);
        $snapB = TenantMonthlyUsageSnapshot::create([
            'tenant_id' => $tenantB->id,
            'billing_month' => '2026-12',
            'peak_active_students' => 25,
            'peak_active_campuses' => 2,
        ]);

        DB::statement('SET ROLE educore_app');
        DB::statement('RESET app.current_tenant_id');

        try {
            $this->assertEmpty(DB::table('tenant_monthly_usage_snapshots')->get());

            PostgresTenantContext::set($tenantA->id);
            $visible = DB::table('tenant_monthly_usage_snapshots')->pluck('id')->toArray();
            $this->assertContains($snapA->id, $visible);
            $this->assertNotContains($snapB->id, $visible);

            $blocked = false;
            DB::statement('SAVEPOINT snap_rls_inject');
            try {
                DB::table('tenant_monthly_usage_snapshots')->insert([
                    'id' => Str::uuid()->toString(),
                    'tenant_id' => $tenantB->id,
                    'billing_month' => '2027-01',
                    'peak_active_students' => 999,
                    'peak_active_campuses' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::statement('RELEASE SAVEPOINT snap_rls_inject');
            } catch (QueryException) {
                $blocked = true;
                DB::statement('ROLLBACK TO SAVEPOINT snap_rls_inject');
            }
            $this->assertTrue($blocked, 'Expected RLS to block cross-tenant snapshot insert.');
        } finally {
            DB::statement('RESET ROLE');
        }
    }
}
