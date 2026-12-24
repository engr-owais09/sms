<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->string('pricing_model', 20)->default('flat_overage')->after('billing_cycle');
            $table->unsignedSmallInteger('duration_months')->default(1)->after('pricing_model');
            $table->string('promo_badge', 80)->nullable()->after('per_student_rate_pkr');
            $table->decimal('promo_price_pkr', 12, 2)->nullable()->after('promo_badge');
            $table->decimal('discount_percentage', 5, 2)->default(0.00)->after('promo_price_pkr');
            $table->jsonb('included_perks_json')->nullable()->after('features_json');
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_featured');
        });

        // Backfill duration_months for any existing yearly plans
        DB::table('subscription_plans')
            ->where('billing_cycle', 'yearly')
            ->update(['duration_months' => 12]);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE subscription_plans DROP CONSTRAINT IF EXISTS chk_sub_plan_cycle');
            DB::statement("ALTER TABLE subscription_plans ADD CONSTRAINT chk_sub_plan_cycle CHECK (billing_cycle IN ('monthly', 'yearly', 'biennial', 'triennial'))");
            DB::statement("ALTER TABLE subscription_plans ADD CONSTRAINT chk_sub_plan_pricing_model CHECK (pricing_model IN ('flat_overage', 'base_plus_student'))");
            DB::statement('ALTER TABLE subscription_plans ADD CONSTRAINT chk_sub_plan_discount CHECK (discount_percentage >= 0 AND discount_percentage <= 100 AND duration_months >= 1)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE subscription_plans DROP CONSTRAINT IF EXISTS chk_sub_plan_discount');
            DB::statement('ALTER TABLE subscription_plans DROP CONSTRAINT IF EXISTS chk_sub_plan_pricing_model');
            DB::statement('ALTER TABLE subscription_plans DROP CONSTRAINT IF EXISTS chk_sub_plan_cycle');
            DB::statement("ALTER TABLE subscription_plans ADD CONSTRAINT chk_sub_plan_cycle CHECK (billing_cycle IN ('monthly', 'yearly'))");
        }

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'pricing_model',
                'duration_months',
                'promo_badge',
                'promo_price_pkr',
                'discount_percentage',
                'included_perks_json',
                'is_featured',
                'sort_order',
            ]);
        });
    }
};
