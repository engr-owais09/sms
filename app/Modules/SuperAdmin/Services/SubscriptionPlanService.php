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

        // Keep legacy tiers ordered neatly after promotional flexible deals
        SubscriptionPlan::where('code', 'starter')->update(['sort_order' => 100, 'duration_months' => 1, 'pricing_model' => 'flat_overage']);
        SubscriptionPlan::where('code', 'growth')->update(['sort_order' => 110, 'duration_months' => 1, 'pricing_model' => 'flat_overage']);
        SubscriptionPlan::where('code', 'enterprise')->update(['sort_order' => 120, 'duration_months' => 12, 'pricing_model' => 'flat_overage']);

        $flexiblePlans = [
            [
                'code' => 'flex_monthly',
                'name' => 'Flex Per-Student (Monthly)',
                'description' => 'Low fixed platform rent plus transparent monthly rent only for active enrolled students.',
                'billing_cycle' => 'monthly',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 1,
                'price_pkr' => 2500.00,
                'per_student_rate_pkr' => 40.00,
                'promo_badge' => 'Minimal Base + Rs. 40/Student',
                'promo_price_pkr' => null,
                'discount_percentage' => 0.00,
                'max_branches' => 1,
                'max_students' => 500,
                'max_staff' => 35,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => false,
                ],
                'included_perks_json' => [
                    'Minimal fixed platform rent',
                    'Pay only for active enrolled students',
                    'Free institute subdomain & SSL',
                    '3-copy A4 vouchers & 80mm receipts',
                ],
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 10,
            ],
            [
                'code' => 'flex_yearly',
                'name' => 'Smart Annual Saver (1-Year)',
                'description' => 'Save 20% on base rent with 2 months free and reduced PKR 30/student monthly rent.',
                'billing_cycle' => 'yearly',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 12,
                'price_pkr' => 24000.00,
                'per_student_rate_pkr' => 30.00,
                'promo_badge' => '2 Months Free • Save 20%',
                'promo_price_pkr' => null,
                'discount_percentage' => 20.00,
                'max_branches' => 2,
                'max_students' => 1000,
                'max_staff' => 75,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'included_perks_json' => [
                    '2 months base fee free (20% off)',
                    'Lower per-student rent (PKR 30/mo)',
                    'Free CSV student migration & onboarding',
                    'Priority WhatsApp & email support',
                ],
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 20,
            ],
            [
                'code' => 'flex_2year',
                'name' => '2-Year Campus Lock',
                'description' => 'Lock your rate for 24 months with 28% off base fee, PKR 25/student rent, and free custom domain setup.',
                'billing_cycle' => 'biennial',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 24,
                'price_pkr' => 43200.00,
                'per_student_rate_pkr' => 25.00,
                'promo_badge' => 'Save 28% + Free Domain Setup',
                'promo_price_pkr' => null,
                'discount_percentage' => 28.00,
                'max_branches' => 5,
                'max_students' => 2500,
                'max_staff' => 150,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'included_perks_json' => [
                    'Save 28% on base fee + PKR 25/student',
                    'Free custom domain setup (.edu.pk / .com)',
                    '24-month price-lock guarantee',
                    'Free opening balances & data migration',
                ],
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 30,
            ],
            [
                'code' => 'flex_3year',
                'name' => '3-Year Founder Deal',
                'description' => 'Our best long-term value: PKR 1 first-month intro offer, lowest PKR 20/student rent, and 36-month rate lock.',
                'billing_cycle' => 'triennial',
                'pricing_model' => 'base_plus_student',
                'duration_months' => 36,
                'price_pkr' => 55800.00,
                'per_student_rate_pkr' => 20.00,
                'promo_badge' => 'Rs. 1 First Month • Save 38%',
                'promo_price_pkr' => 1.00,
                'discount_percentage' => 38.00,
                'max_branches' => 10,
                'max_students' => 5000,
                'max_staff' => 300,
                'features_json' => [
                    'finance' => true,
                    'attendance' => true,
                    'exams' => true,
                    'bilingual_pdf' => true,
                    'sms_alerts' => true,
                ],
                'included_perks_json' => [
                    'First month base fee just PKR 1 (intro promo)',
                    'Lowest rent: PKR 20/student/month',
                    'Free custom domain setup, SSL & full migration',
                    '36-month rate lock + dedicated priority support',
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
