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
            if (!Schema::hasColumn('subscription_plans', 'student_slabs_json')) {
                $table->jsonb('student_slabs_json')->nullable()->after('per_student_rate_pkr');
            }
            if (!Schema::hasColumn('subscription_plans', 'included_campuses')) {
                $table->unsignedSmallInteger('included_campuses')->default(1)->after('student_slabs_json');
            }
            if (!Schema::hasColumn('subscription_plans', 'extra_campus_rate_pkr')) {
                $table->decimal('extra_campus_rate_pkr', 10, 2)->default(0.00)->after('included_campuses');
            }
            if (!Schema::hasColumn('subscription_plans', 'unlimited_campuses')) {
                $table->boolean('unlimited_campuses')->default(false)->after('max_branches');
            }
            if (!Schema::hasColumn('subscription_plans', 'unlimited_students')) {
                $table->boolean('unlimited_students')->default(false)->after('max_students');
            }
        });

        Schema::table('subscription_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_invoices', 'invoice_type')) {
                $table->string('invoice_type', 20)->default('subscription')->after('invoice_number');
            }
            if (!Schema::hasColumn('subscription_invoices', 'campus_addon_amount_pkr')) {
                $table->decimal('campus_addon_amount_pkr', 12, 2)->default(0.00)->after('overage_amount_pkr');
            }
            if (!Schema::hasColumn('subscription_invoices', 'extra_campus_count')) {
                $table->unsignedSmallInteger('extra_campus_count')->default(0)->after('active_student_count');
            }
            if (!Schema::hasColumn('subscription_invoices', 'usage_breakdown_json')) {
                $table->jsonb('usage_breakdown_json')->nullable()->after('extra_campus_count');
            }
        });

        // Replace unique index so base_term and monthly_usage invoices can share the same billing_period_start
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->dropUnique('uk_sub_inv_period');
            $table->unique(
                ['tenant_id', 'tenant_subscription_id', 'invoice_type', 'billing_period_start'],
                'uk_sub_inv_type_period'
            );
        });

        if (!Schema::hasTable('tenant_monthly_usage_snapshots')) {
            Schema::create('tenant_monthly_usage_snapshots', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->char('billing_month', 7); // YYYY-MM
                $table->unsignedInteger('peak_active_students')->default(0);
                $table->unsignedSmallInteger('peak_active_campuses')->default(0);
                $table->unsignedInteger('last_recorded_students')->default(0);
                $table->unsignedSmallInteger('last_recorded_campuses')->default(0);
                $table->timestamp('recorded_at')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'billing_month'], 'uk_tenant_usage_month');
                $table->index(['billing_month', 'tenant_id']);
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE subscription_plans DROP CONSTRAINT IF EXISTS chk_sub_plan_campus_addon');
            DB::statement('ALTER TABLE subscription_plans ADD CONSTRAINT chk_sub_plan_campus_addon CHECK (included_campuses >= 1 AND extra_campus_rate_pkr >= 0)');

            DB::statement('ALTER TABLE subscription_invoices DROP CONSTRAINT IF EXISTS chk_sub_inv_type');
            DB::statement("ALTER TABLE subscription_invoices ADD CONSTRAINT chk_sub_inv_type CHECK (invoice_type IN ('subscription', 'base_term', 'monthly_usage'))");

            DB::statement('ALTER TABLE subscription_invoices DROP CONSTRAINT IF EXISTS chk_sub_inv_campus_addon');
            DB::statement('ALTER TABLE subscription_invoices ADD CONSTRAINT chk_sub_inv_campus_addon CHECK (campus_addon_amount_pkr >= 0)');

            DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON tenant_monthly_usage_snapshots TO educore_app');
            DB::statement('ALTER TABLE tenant_monthly_usage_snapshots ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE tenant_monthly_usage_snapshots FORCE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS tenant_monthly_usage_snapshots_tenant_isolation ON tenant_monthly_usage_snapshots');
            DB::statement("
                CREATE POLICY tenant_monthly_usage_snapshots_tenant_isolation ON tenant_monthly_usage_snapshots
                    FOR ALL
                    TO educore_app
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
            ");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP POLICY IF EXISTS tenant_monthly_usage_snapshots_tenant_isolation ON tenant_monthly_usage_snapshots');
            DB::statement('ALTER TABLE tenant_monthly_usage_snapshots NO FORCE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE tenant_monthly_usage_snapshots DISABLE ROW LEVEL SECURITY');

            DB::statement('ALTER TABLE subscription_invoices DROP CONSTRAINT IF EXISTS chk_sub_inv_campus_addon');
            DB::statement('ALTER TABLE subscription_invoices DROP CONSTRAINT IF EXISTS chk_sub_inv_type');
            DB::statement('ALTER TABLE subscription_plans DROP CONSTRAINT IF EXISTS chk_sub_plan_campus_addon');
        }

        Schema::dropIfExists('tenant_monthly_usage_snapshots');

        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->dropUnique('uk_sub_inv_type_period');
            $table->unique(['tenant_id', 'tenant_subscription_id', 'billing_period_start'], 'uk_sub_inv_period');
            $table->dropColumn([
                'invoice_type',
                'campus_addon_amount_pkr',
                'extra_campus_count',
                'usage_breakdown_json',
            ]);
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'student_slabs_json',
                'included_campuses',
                'extra_campus_rate_pkr',
                'unlimited_campuses',
                'unlimited_students',
            ]);
        });
    }
};
