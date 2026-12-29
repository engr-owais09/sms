<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_subscriptions', 'grace_until')) {
                $table->timestamp('grace_until')->nullable()->after('current_period_end');
            }
            if (!Schema::hasColumn('tenant_subscriptions', 'grace_reason')) {
                $table->string('grace_reason', 255)->nullable()->after('grace_until');
            }
        });

        if (!Schema::hasTable('subscription_payment_submissions')) {
            Schema::create('subscription_payment_submissions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignUuid('subscription_invoice_id')->constrained('subscription_invoices')->cascadeOnDelete();
                $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('payment_method', 30)->default('bank_transfer');
                $table->string('transaction_reference', 100);
                $table->decimal('amount_pkr', 12, 2);
                $table->string('proof_path', 255)->nullable();
                $table->string('notes', 500)->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('rejection_reason', 500)->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['status', 'created_at']);
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE tenant_subscriptions DROP CONSTRAINT IF EXISTS chk_tenant_sub_status');
            DB::statement("ALTER TABLE tenant_subscriptions ADD CONSTRAINT chk_tenant_sub_status CHECK (status IN ('trial', 'active', 'past_due', 'suspended', 'cancelled', 'pending_verification'))");

            DB::statement('DROP INDEX IF EXISTS uk_tenant_active_sub');
            DB::statement("CREATE UNIQUE INDEX uk_tenant_active_sub ON tenant_subscriptions (tenant_id) WHERE status IN ('trial', 'active', 'past_due', 'pending_verification')");

            DB::statement('ALTER TABLE subscription_payment_submissions DROP CONSTRAINT IF EXISTS chk_sub_pay_sub_status');
            DB::statement("ALTER TABLE subscription_payment_submissions ADD CONSTRAINT chk_sub_pay_sub_status CHECK (status IN ('pending', 'approved', 'rejected'))");

            DB::statement('ALTER TABLE subscription_payment_submissions DROP CONSTRAINT IF EXISTS chk_sub_pay_sub_method');
            DB::statement("ALTER TABLE subscription_payment_submissions ADD CONSTRAINT chk_sub_pay_sub_method CHECK (payment_method IN ('bank_transfer', '1bill', 'jazzcash', 'easypaisa', 'card'))");

            DB::statement('ALTER TABLE subscription_payment_submissions DROP CONSTRAINT IF EXISTS chk_sub_pay_sub_amt_pos');
            DB::statement('ALTER TABLE subscription_payment_submissions ADD CONSTRAINT chk_sub_pay_sub_amt_pos CHECK (amount_pkr > 0)');

            DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON subscription_payment_submissions TO educore_app');
            DB::statement('ALTER TABLE subscription_payment_submissions ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE subscription_payment_submissions FORCE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS subscription_payment_submissions_tenant_isolation ON subscription_payment_submissions');
            DB::statement("
                CREATE POLICY subscription_payment_submissions_tenant_isolation ON subscription_payment_submissions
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
            DB::statement('DROP POLICY IF EXISTS subscription_payment_submissions_tenant_isolation ON subscription_payment_submissions');
            DB::statement('ALTER TABLE subscription_payment_submissions NO FORCE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE subscription_payment_submissions DISABLE ROW LEVEL SECURITY');
        }

        Schema::dropIfExists('subscription_payment_submissions');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS uk_tenant_active_sub');
            DB::statement("CREATE UNIQUE INDEX uk_tenant_active_sub ON tenant_subscriptions (tenant_id) WHERE status IN ('trial', 'active', 'past_due')");

            DB::statement('ALTER TABLE tenant_subscriptions DROP CONSTRAINT IF EXISTS chk_tenant_sub_status');
            DB::statement("ALTER TABLE tenant_subscriptions ADD CONSTRAINT chk_tenant_sub_status CHECK (status IN ('trial', 'active', 'past_due', 'suspended', 'cancelled'))");
        }

        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_subscriptions', 'grace_reason')) {
                $table->dropColumn('grace_reason');
            }
            if (Schema::hasColumn('tenant_subscriptions', 'grace_until')) {
                $table->dropColumn('grace_until');
            }
        });
    }
};
