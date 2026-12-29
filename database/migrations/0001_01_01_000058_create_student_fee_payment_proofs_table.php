<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_fee_payment_proofs')) {
            Schema::create('student_fee_payment_proofs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignUuid('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignUuid('fee_invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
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
                $table->foreignUuid('fee_payment_id')->nullable()->constrained('fee_payments')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['fee_invoice_id', 'status']);
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE student_fee_payment_proofs DROP CONSTRAINT IF EXISTS chk_stu_fee_proof_status');
            DB::statement("ALTER TABLE student_fee_payment_proofs ADD CONSTRAINT chk_stu_fee_proof_status CHECK (status IN ('pending', 'approved', 'rejected'))");

            DB::statement('ALTER TABLE student_fee_payment_proofs DROP CONSTRAINT IF EXISTS chk_stu_fee_proof_method');
            DB::statement("ALTER TABLE student_fee_payment_proofs ADD CONSTRAINT chk_stu_fee_proof_method CHECK (payment_method IN ('bank_transfer', '1bill', 'jazzcash', 'easypaisa', 'cheque'))");

            DB::statement('ALTER TABLE student_fee_payment_proofs DROP CONSTRAINT IF EXISTS chk_stu_fee_proof_amt_pos');
            DB::statement('ALTER TABLE student_fee_payment_proofs ADD CONSTRAINT chk_stu_fee_proof_amt_pos CHECK (amount_pkr > 0)');

            DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON student_fee_payment_proofs TO educore_app');
            DB::statement('ALTER TABLE student_fee_payment_proofs ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE student_fee_payment_proofs FORCE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS student_fee_payment_proofs_tenant_isolation ON student_fee_payment_proofs');
            DB::statement("
                CREATE POLICY student_fee_payment_proofs_tenant_isolation ON student_fee_payment_proofs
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
            DB::statement('DROP POLICY IF EXISTS student_fee_payment_proofs_tenant_isolation ON student_fee_payment_proofs');
            DB::statement('ALTER TABLE student_fee_payment_proofs NO FORCE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE student_fee_payment_proofs DISABLE ROW LEVEL SECURITY');
        }

        Schema::dropIfExists('student_fee_payment_proofs');
    }
};
