<?php

namespace App\Modules\SuperAdmin\Services;

use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use Illuminate\Support\Collection;

class SubscriptionPlanService
{
    public function seedDefaultPlans(): Collection
    {
        $plans = [
            [
                'code' => 'starter',
                'name' => 'Starter Campus',
                'description' => 'Single-campus school or academy plan up to 250 students.',
                'billing_cycle' => 'monthly',
                'price_pkr' => 15000.00,
                'per_student_rate_pkr' => 0.00,
                'max_branches' => 1,
                'max_students' => 250,
                'max_staff' => 30,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => false,
                ],
                'is_active' => true,
            ],
            [
                'code' => 'growth',
                'name' => 'Growth Multi-Branch',
                'description' => 'Growing network up to 5 campuses and 1,500 active students.',
                'billing_cycle' => 'monthly',
                'price_pkr' => 35000.00,
                'per_student_rate_pkr' => 50.00,
                'max_branches' => 5,
                'max_students' => 1500,
                'max_staff' => 150,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'is_active' => true,
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise Network',
                'description' => 'Flagship school/academy chain with high-volume quotas.',
                'billing_cycle' => 'yearly',
                'pricing_model' => 'flat_overage',
                'duration_months' => 12,
                'price_pkr' => 360000.00,
                'per_student_rate_pkr' => 35.00,
                'max_branches' => 50,
                'max_students' => 25000,
                'max_staff' => 2500,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'is_active' => true,
                'sort_order' => 120,
            ],
        ];

        $result = collect();
        foreach ($plans as $planData) {
            $result->push(
                SubscriptionPlan::firstOrCreate(['code' => $planData['code']], $planData)
            );
        }

        return $result;
    }

    public function seedFlexibleAndMultiYearPlans(): Collection
    {
        $this->seedDefaultPlans();

        // Hide legacy flat-overage tiers from public catalog & onboarding (preserved for existing tenants/tests)
        SubscriptionPlan::where('code', 'starter')->update(['is_active' => false, 'sort_order' => 100, 'duration_months' => 1, 'pricing_model' => 'flat_overage']);
        SubscriptionPlan::where('code', 'growth')->update(['is_active' => false, 'sort_order' => 110, 'duration_months' => 1, 'pricing_model' => 'flat_overage']);
        SubscriptionPlan::where('code', 'enterprise')->update(['is_active' => false, 'sort_order' => 120, 'duration_months' => 12, 'pricing_model' => 'flat_overage']);

        $defaultSlabs = UsageMeteringService::DEFAULT_STUDENT_SLABS;

        $flexiblePlans = [
            [
                'code' => 'flex_monthly',
                'name' => 'Flex Monthly (Split Billing)',
                'description' => 'Monthly base fee + separate monthly student usage billed via progressive slabs (PKR 40→20/stu). Unlimited students & campuses.',
                'billing_cycle' => 'monthly',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 1,
                'price_pkr' => 2500.00,
                'per_student_rate_pkr' => 40.00,
                'student_slabs_json' => $defaultSlabs,
                'included_campuses' => 1,
                'extra_campus_rate_pkr' => 1000.00,
                'promo_badge' => 'Unlimited • Rs. 40→20/Stu Slabs',
                'promo_price_pkr' => null,
                'discount_percentage' => 0.00,
                'max_branches' => 9999,
                'unlimited_campuses' => true,
                'max_students' => 999999,
                'unlimited_students' => true,
                'max_staff' => 9999,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => false,
                ],
                'included_perks_json' => [
                    'Unlimited students & campuses (no hard caps)',
                    '1 main campus included (+PKR 1,000/mo extra campus)',
                    'Progressive slabs: PKR 40 → 30 → 25 → 20/stu/mo',
                    'Free institute subdomain, SSL & 3-copy A4 vouchers',
                ],
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 10,
            ],
            [
                'code' => 'flex_yearly',
                'name' => 'Smart Annual Saver (1-Year)',
                'description' => 'Save 20% on base fee upfront (2 months free). Separate monthly usage via progressive slabs (PKR 40→20/stu).',
                'billing_cycle' => 'yearly',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 12,
                'price_pkr' => 24000.00,
                'per_student_rate_pkr' => 40.00,
                'student_slabs_json' => $defaultSlabs,
                'included_campuses' => 1,
                'extra_campus_rate_pkr' => 1000.00,
                'promo_badge' => '2 Months Free • Save 20%',
                'promo_price_pkr' => null,
                'discount_percentage' => 20.00,
                'max_branches' => 9999,
                'unlimited_campuses' => true,
                'max_students' => 999999,
                'unlimited_students' => true,
                'max_staff' => 9999,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'included_perks_json' => [
                    '2 months base fee free (20% off upfront term)',
                    'Separate monthly student bill — no big upfront risk',
                    'Unlimited students & campuses (1 included + PKR 1,000/extra)',
                    'Free CSV migration & priority WhatsApp support',
                ],
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 20,
            ],
            [
                'code' => 'flex_2year',
                'name' => '2-Year Campus Lock',
                'description' => 'Save 28% on 24-month base fee + free custom domain setup. Pay progressive student rent monthly as you grow.',
                'billing_cycle' => 'biennial',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 24,
                'price_pkr' => 43200.00,
                'per_student_rate_pkr' => 40.00,
                'student_slabs_json' => $defaultSlabs,
                'included_campuses' => 1,
                'extra_campus_rate_pkr' => 1000.00,
                'promo_badge' => 'Save 28% + Free Domain Setup',
                'promo_price_pkr' => null,
                'discount_percentage' => 28.00,
                'max_branches' => 9999,
                'unlimited_campuses' => true,
                'max_students' => 999999,
                'unlimited_students' => true,
                'max_staff' => 9999,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'included_perks_json' => [
                    'Save 28% on base fee + 24-month rate lock',
                    'Free custom domain setup (.edu.pk / .com)',
                    'Unlimited students & campuses (1 included + PKR 1,000/extra)',
                    'Free opening balances & full data migration',
                ],
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 30,
            ],
            [
                'code' => 'flex_3year',
                'name' => '3-Year Founder Deal',
                'description' => 'Best long-term commitment: PKR 1 first-month intro offer, 38% off base fee, and separate monthly progressive student rent.',
                'billing_cycle' => 'triennial',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 36,
                'price_pkr' => 55800.00,
                'per_student_rate_pkr' => 40.00,
                'student_slabs_json' => $defaultSlabs,
                'included_campuses' => 1,
                'extra_campus_rate_pkr' => 1000.00,
                'promo_badge' => 'Rs. 1 First Month • Save 38%',
                'promo_price_pkr' => 1.00,
                'discount_percentage' => 38.00,
                'max_branches' => 9999,
                'unlimited_campuses' => true,
                'max_students' => 999999,
                'unlimited_students' => true,
                'max_staff' => 9999,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'included_perks_json' => [
                    'First month base fee just PKR 1 (intro promo)',
                    'Save 38% + 36-month base fee rate lock',
                    'Unlimited students & campuses (1 included + PKR 1,000/extra)',
                    'Free custom domain, SSL, migration & priority support',
                ],
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 40,
            ],
        ];

        $result = collect();
        foreach ($flexiblePlans as $planData) {
            $result->push(
                SubscriptionPlan::updateOrCreate(['code' => $planData['code']], $planData)
            );
        }

        return $result;
    }
}
