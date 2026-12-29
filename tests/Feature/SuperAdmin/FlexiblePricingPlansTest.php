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

    public function test_flexible_and_multi_year_plans_seed_and_calculate_base_plus_student_invoices(): void
    {
        $seeded = (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();
        $this->assertCount(4, $seeded);
        $this->assertEquals(7, SubscriptionPlan::count());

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

        // Monthly Flex: 2,500 + (3 * 40 * 1) = 2,620
        $subM = $billing->subscribeTenant($tenant, $flexMonthly);
        $this->assertEquals(now()->addMonths(1)->toDateString(), $subM->current_period_end->toDateString());
        $invM = $billing->generateInvoice($subM);
        $this->assertEquals(2500.00, (float) $invM->base_amount_pkr);
        $this->assertEquals(120.00, (float) $invM->overage_amount_pkr);
        $this->assertEquals(2620.00, (float) $invM->total_amount_pkr);

        // 1-Year Flex: 24,000 + (3 * 30 * 12) = 25,080
        $subY = $billing->subscribeTenant($tenant, $flexYearly);
        $this->assertEquals(now()->addMonths(12)->toDateString(), $subY->current_period_end->toDateString());
        $invY = $billing->generateInvoice($subY);
        $this->assertEquals(24000.00, (float) $invY->base_amount_pkr);
        $this->assertEquals(1080.00, (float) $invY->overage_amount_pkr);
        $this->assertEquals(25080.00, (float) $invY->total_amount_pkr);

        // 2-Year Flex: 43,200 + (3 * 25 * 24) = 45,000
        $sub2 = $billing->subscribeTenant($tenant, $flex2Year);
        $this->assertEquals(now()->addMonths(24)->toDateString(), $sub2->current_period_end->toDateString());
        $inv2 = $billing->generateInvoice($sub2);
        $this->assertEquals(45000.00, (float) $inv2->total_amount_pkr);

        // 3-Year Founder Deal: 55,800 + (3 * 20 * 36) = 57,960
        $sub3 = $billing->subscribeTenant($tenant, $flex3Year);
        $this->assertEquals(now()->addMonths(36)->toDateString(), $sub3->current_period_end->toDateString());
        $inv3 = $billing->generateInvoice($sub3);
        $this->assertEquals(57960.00, (float) $inv3->total_amount_pkr);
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
            ->set('perStudentRatePkr', 22)
            ->set('promoBadge', 'Intro Offer')
            ->set('discountPercentage', 30)
            ->call('createPlan')
            ->assertSee('Subscription plan created successfully!');

        $custom = SubscriptionPlan::where('code', 'custom_2yr')->firstOrFail();
        $this->assertEquals(24, $custom->durationMonths());
        $this->assertEquals('base_plus_student', $custom->pricing_model);
        $this->assertEquals(1500.00, $custom->effectiveMonthlyBasePkr());
    }

    public function test_central_landing_page_renders_flexible_per_student_and_multi_year_promos_in_en_and_ur(): void
    {
        (new SubscriptionPlanService())->seedFlexibleAndMultiYearPlans();

        $en = $this->get('http://127.0.0.1/?lang=en');
        $en->assertOk();
        $en->assertSee('Estimate Your Monthly Cost');
        $en->assertSee('First Month Base: PKR 1');
        $en->assertSee('3-Year Founder Deal');
        $en->assertSee('+ PKR 40 / student / mo');
        $en->assertSee('student-count-slider', false);
        $en->assertSee('data-plan-filter="triennial"', false);

        $ur = $this->get('http://127.0.0.1/?lang=ur');
        $ur->assertOk();
        $ur->assertSee('<html lang="ur" dir="rtl"', false);
        $ur->assertSee('اپنے ماہانہ خرچ کا اندازہ لگائیں');
        $ur->assertSee('پہلا مہینہ بیس فیس: صرف PKR 1');
        $ur->assertSee('1 روپیہ ڈیل');
    }
}
