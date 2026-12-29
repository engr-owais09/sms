<?php

namespace Tests\Feature\SuperAdmin;

use App\Core\Tenancy\PostgresTenantContext;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Student\Models\Student;
use App\Modules\SuperAdmin\Livewire\SubscriptionPlanManager;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Services\SubscriptionBillingService;
use App\Modules\SuperAdmin\Services\SubscriptionPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FlexiblePricingPlansTest extends TestCase
{
    use RefreshDatabase;

    public function test_flexible_and_multi_year_plans_seed_and_calculate_split_billing_invoices(): void
    {
        $seeded = (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $this->assertCount(4, $seeded);
        $this->assertEquals(7, SubscriptionPlan::count());
        $this->assertEquals(4, SubscriptionPlan::where('is_active', true)->count());
        $this->assertFalse((bool) SubscriptionPlan::where('code', 'starter')->value('is_active'));
        $this->assertFalse((bool) SubscriptionPlan::where('code', 'growth')->value('is_active'));
        $this->assertFalse((bool) SubscriptionPlan::where('code', 'enterprise')->value('is_active'));

        $flexMonthly = SubscriptionPlan::where('code', 'flex_monthly')->firstOrFail();
        $flexYearly = SubscriptionPlan::where('code', 'flex_yearly')->firstOrFail();
        $flex2Year = SubscriptionPlan::where('code', 'flex_2year')->firstOrFail();
        $flex3Year = SubscriptionPlan::where('code', 'flex_3year')->firstOrFail();

        $this->assertEquals(1, $flexMonthly->durationMonths());
        $this->assertEquals(12, $flexYearly->durationMonths());
        $this->assertEquals(24, $flex2Year->durationMonths());
        $this->assertEquals(36, $flex3Year->durationMonths());
        $this->assertEquals(1.00, (float) $flex3Year->promo_price_pkr);
        $this->assertEquals(1550.00, $flex3Year->effectiveMonthlyBasePkr());
        $this->assertTrue($flexMonthly->isPerStudentRent());
        $this->assertTrue($flexMonthly->hasProgressiveSlabs());
        $this->assertTrue($flexMonthly->unlimited_students);
        $this->assertTrue($flexMonthly->unlimited_campuses);
        $this->assertEquals(1, $flexMonthly->included_campuses);
        $this->assertEquals(1000.00, (float) $flexMonthly->extra_campus_rate_pkr);

        $tenant = Tenant::create([
            'name' => 'Flex Academy',
            'slug' => 'flex-acad',
            'type' => 'academy',
            'status' => 'active',
        ]);
        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Campus',
            'code' => 'FA-1',
            'city' => 'Lahore',
            'is_main' => true,
        ]);

        PostgresTenantContext::set($tenant->id);

        // Create 3 active students
        for ($i = 1; $i <= 3; $i++) {
            Student::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'admission_number' => "FA-00{$i}",
                'first_name' => "Student{$i}",
                'last_name' => 'Test',
                'date_of_birth' => '2012-01-01',
                'admission_date' => '2026-04-01',
                'status' => 'active',
            ]);
        }

        $billing = new SubscriptionBillingService();

        // Method A Split Billing: base_term invoice charges ONLY the base fee upfront;
        // monthly_usage invoice bills the 3 active students separately via progressive slabs (3 * 40 = 120).
        $subM = $billing->subscribeTenant($tenant, $flexMonthly);
        $this->assertEquals(now()->addMonths(1)->toDateString(), $subM->current_period_end->toDateString());
        $invM = $billing->generateInvoice($subM);
        $this->assertEquals('base_term', $invM->invoice_type);
        $this->assertEquals(2500.00, (float) $invM->base_amount_pkr);
        $this->assertEquals(0.00, (float) $invM->overage_amount_pkr);
        $this->assertEquals(2500.00, (float) $invM->total_amount_pkr);

        $usageM = $billing->generateMonthlyUsageInvoice($subM);
        $this->assertNotNull($usageM);
        $this->assertEquals('monthly_usage', $usageM->invoice_type);
        $this->assertEquals(0.00, (float) $usageM->base_amount_pkr);
        $this->assertEquals(120.00, (float) $usageM->overage_amount_pkr);
        $this->assertEquals(0.00, (float) $usageM->campus_addon_amount_pkr);
        $this->assertEquals(120.00, (float) $usageM->total_amount_pkr);

        // 1-Year Flex base_term = 24,000 upfront (student rent NOT bundled)
        $subY = $billing->subscribeTenant($tenant, $flexYearly);
        $this->assertEquals(now()->addMonths(12)->toDateString(), $subY->current_period_end->toDateString());
        $invY = $billing->generateInvoice($subY);
        $this->assertEquals('base_term', $invY->invoice_type);
        $this->assertEquals(24000.00, (float) $invY->base_amount_pkr);
        $this->assertEquals(0.00, (float) $invY->overage_amount_pkr);
        $this->assertEquals(24000.00, (float) $invY->total_amount_pkr);

        // 2-Year Flex base_term = 43,200 upfront
        $sub2 = $billing->subscribeTenant($tenant, $flex2Year);
        $this->assertEquals(now()->addMonths(24)->toDateString(), $sub2->current_period_end->toDateString());
        $inv2 = $billing->generateInvoice($sub2);
        $this->assertEquals(43200.00, (float) $inv2->total_amount_pkr);

        // 3-Year Founder Deal base_term = 55,800 upfront
        $sub3 = $billing->subscribeTenant($tenant, $flex3Year);
        $this->assertEquals(now()->addMonths(36)->toDateString(), $sub3->current_period_end->toDateString());
        $inv3 = $billing->generateInvoice($sub3);
        $this->assertEquals(55800.00, (float) $inv3->total_amount_pkr);
    }

    public function test_super_admin_plan_manager_seeds_flexible_catalog_and_creates_custom_plan(): void
    {
        Livewire::test(SubscriptionPlanManager::class)
            ->call('seedFlexibleCatalog')
            ->assertSee('Flexible per-student and multi-year promotional plans seeded successfully!')
            ->assertSee('3-Year Founder Deal')
            ->assertSee('Rs. 1 First Month')
            ->set('code', 'custom_2yr')
            ->set('name', 'Custom 2-Year Campus')
            ->set('billingCycle', 'biennial')
            ->set('pricingModel', 'base_plus_student')
            ->set('pricePkr', 36000)
            ->set('slab1Rate', 45)
            ->set('slab2Rate', 35)
            ->set('slab3Rate', 28)
            ->set('slab4Rate', 22)
            ->set('includedCampuses', 1)
            ->set('extraCampusRatePkr', 1200)
            ->set('unlimitedCampuses', true)
            ->set('unlimitedStudents', true)
            ->set('promoBadge', 'Intro Offer')
            ->set('discountPercentage', 30)
            ->call('createPlan')
            ->assertSee('Subscription plan created successfully!');

        $custom = SubscriptionPlan::where('code', 'custom_2yr')->firstOrFail();
        $this->assertEquals(24, $custom->durationMonths());
        $this->assertEquals('base_plus_student', $custom->pricing_model);
        $this->assertEquals(1500.00, $custom->effectiveMonthlyBasePkr());
        $this->assertTrue($custom->unlimited_campuses);
        $this->assertTrue($custom->unlimited_students);
        $this->assertEquals(1200.00, (float) $custom->extra_campus_rate_pkr);
        $this->assertEquals(45.00, $custom->startingStudentRatePkr());
        $this->assertEquals(22.00, $custom->lowestStudentRatePkr());
    }

    public function test_central_landing_page_renders_split_billing_and_progressive_slabs_in_en_and_ur(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();

        $en = $this->get('http://127.0.0.1/?lang=en');
        $en->assertOk();
        $en->assertSee('Estimate Your Monthly Cost');
        $en->assertSee('First Month Base: PKR 1');
        $en->assertSee('3-Year Founder Deal');
        $en->assertSee('Slabs: PKR 40 → 20 / student / mo');
        $en->assertSee('Unlimited active students');
        $en->assertSee('student-count-slider', false);
        $en->assertSee('campus-count-select', false);
        $en->assertSee('data-plan-filter="triennial"', false);
        $en->assertDontSee('Starter Campus');
        $en->assertDontSee('Growth Multi-Branch');
        $en->assertDontSee('Enterprise Network');

        $ur = $this->get('http://127.0.0.1/?lang=ur');
        $ur->assertOk();
        $ur->assertSee('<html lang="ur" dir="rtl"', false);
        $ur->assertSee('اپنے ماہانہ خرچ کا اندازہ لگائیں');
        $ur->assertSee('پہلا مہینہ بیس فیس: صرف PKR 1');
        $ur->assertSee('1 روپیہ ڈیل');
        $ur->assertSee('لا محدود فعال طلبہ');
    }
}
