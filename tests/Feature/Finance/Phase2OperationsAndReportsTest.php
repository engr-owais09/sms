<?php

namespace Tests\Feature\Finance;

use App\Core\Tenancy\PostgresTenantContext;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Finance\Livewire\ExpenseAndRefundConsole;
use App\Modules\Finance\Livewire\GeneralLedgerExplorer;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\FeeInvoice;
use App\Modules\Finance\Models\FeePayment;
use App\Modules\Finance\Models\StudentFeePaymentProof;
use App\Modules\Finance\Services\ExpenseVoucherService;
use App\Modules\Finance\Services\GeneralLedgerService;
use App\Modules\Institute\Livewire\InstituteSettingsManager;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\Student\Models\Guardian;
use App\Modules\Student\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase2OperationsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private function setTenantContext(Tenant $tenant, Branch $branch): void
    {
        app(TenantContext::class)->setTenant($tenant);
        app(TenantContext::class)->setBranch($branch);
        PostgresTenantContext::set($tenant->id);
        setPermissionsTeamId($tenant->id);
    }

    private function provisionSchool(string $slug, string $email): array
    {
        return (new TenantProvisioningService())->provision([
            'name' => ucfirst($slug) . ' School',
            'slug' => $slug,
            'type' => 'school',
            'city' => 'Lahore',
            'owner_name' => 'Owner ' . $slug,
            'owner_email' => $email,
            'owner_password' => 'StrongPass#2026',
            'branch_name' => 'Main Campus',
            'seed_financial_defaults' => true,
        ]);
    }

    public function test_institute_settings_updates_profile_logo_and_enforces_rbac(): void
    {
        Storage::fake('public');
        $p = $this->provisionSchool('settings-school', 'owner@settings.test');
        $tenant = $p['tenant'];
        $branch = $p['branch'];
        $owner = $p['owner'];

        $this->setTenantContext($tenant, $branch);

        $page = $this->actingAs($owner)->get("http://{$tenant->slug}.localhost/settings/institute");
        $page->assertOk();
        $page->assertSee('Institute Profile &amp; Branding', false);

        $this->setTenantContext($tenant, $branch);
        $this->actingAs($owner);

        $logo = UploadedFile::fake()->image('school-logo.png', 200, 200);
        Livewire::test(InstituteSettingsManager::class)
            ->set('name', 'Renamed Elite School')
            ->set('brandColor', '#0f766e')
            ->set('feeDueDay', 15)
            ->set('lateFeeAmount', 750)
            ->set('voucherFooterNote', 'Pay at any HBL branch.')
            ->set('logoFile', $logo)
            ->call('saveSettings')
            ->assertSee('Institute settings updated successfully.');

        $fresh = $tenant->fresh();
        $this->assertEquals('Renamed Elite School', $fresh->name);
        $this->assertEquals('#0f766e', $fresh->settings['brand_color']);
        $this->assertEquals(15, $fresh->settings['fee_due_day']);
        $this->assertEquals(750, $fresh->settings['late_fee_amount']);
        $this->assertEquals('Pay at any HBL branch.', $fresh->settings['voucher_footer_note']);
        Storage::disk('public')->assertExists($fresh->settings['logo_path']);

        Livewire::test(InstituteSettingsManager::class)
            ->call('removeLogo')
            ->assertSee('Institute logo removed.');
        $this->assertArrayNotHasKey('logo_path', $tenant->fresh()->settings);

        // Unauthorized teacher gets 403
        $teacher = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Teacher',
            'email' => 'teacher@settings.test',
            'password' => Hash::make('StrongPass#2026'),
            'status' => 'active',
        ]);
        $perm = Permission::firstOrCreate(['name' => 'students.view', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web', 'tenant_id' => $tenant->id]);
        $role->syncPermissions([$perm]);
        $teacher->assignRole($role);

        $this->actingAs($teacher)
            ->get("http://{$tenant->slug}.localhost/settings/institute")
            ->assertForbidden();
    }

    public function test_parent_fee_proof_upload_accountant_verification_pnl_collections_and_statement(): void
    {
        Storage::fake('local');
        $a = $this->provisionSchool('fin-alpha', 'owner@finalpha.test');
        $b = $this->provisionSchool('fin-beta', 'owner@finbeta.test');

        $this->setTenantContext($a['tenant'], $a['branch']);

        $studentA = Student::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'admission_number' => 'FA-101',
            'first_name' => 'Zain',
            'last_name' => 'Ahmed',
            'date_of_birth' => '2013-02-01',
            'admission_date' => '2026-04-01',
            'status' => 'active',
        ]);

        $parentUser = User::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'name' => 'Parent Ahmed',
            'email' => 'parent@finalpha.test',
            'password' => Hash::make('StrongPass#2026'),
            'status' => 'active',
        ]);
        $parentRole = Role::firstOrCreate(['name' => 'parent', 'guard_name' => 'web', 'tenant_id' => $a['tenant']->id]);
        $parentUser->assignRole($parentRole);

        $guardian = Guardian::create([
            'tenant_id' => $a['tenant']->id,
            'user_id' => $parentUser->id,
            'first_name' => 'Ahmed',
            'last_name' => 'Father',
            'phone' => '03001122334',
        ]);
        $guardian->students()->attach($studentA->id, ['relationship' => 'father', 'is_primary' => true]);

        $invoiceA = FeeInvoice::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'student_id' => $studentA->id,
            'invoice_number' => 'INV-2026-101',
            'invoice_type' => 'school_monthly',
            'billing_period' => '2026-12',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'subtotal' => 8000,
            'discount_amount' => 0,
            'late_fee_amount' => 0,
            'total_amount' => 8000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        // Post corresponding AR/Revenue entry so Trial Balance & P&L reflect billed revenue
        $arAcc = ChartOfAccount::where('tenant_id', $a['tenant']->id)->where('account_code', '1200')->firstOrFail();
        $revAcc = ChartOfAccount::where('tenant_id', $a['tenant']->id)->where('account_code', '4010')->firstOrFail();
        $expAcc = ChartOfAccount::where('tenant_id', $a['tenant']->id)->where('account_type', 'expense')->firstOrFail();
        $cashAcc = ChartOfAccount::where('tenant_id', $a['tenant']->id)->where('account_code', '1010')->firstOrFail();

        (new GeneralLedgerService())->postEntry([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'entry_date' => now()->toDateString(),
            'source_type' => 'invoice_accrual',
            'source_id' => $invoiceA->id,
            'description' => 'Tuition billed for INV-2026-101',
        ], [
            ['account_id' => $arAcc->id, 'entry_type' => 'debit', 'amount' => 8000],
            ['account_id' => $revAcc->id, 'entry_type' => 'credit', 'amount' => 8000],
        ], $a['owner']);

        (new ExpenseVoucherService())->createExpenseVoucher([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'payee_name' => 'LESCO Electric',
            'amount' => 2500,
            'payment_method' => 'cash',
            'debit_account_id' => $expAcc->id,
            'credit_account_id' => $cashAcc->id,
            'description' => 'December bill',
        ], $a['owner']);

        // 1. Parent uploads fee proof slip
        $slip = UploadedFile::fake()->create('fee-slip.pdf', 80, 'application/pdf');
        $uploadRes = $this->actingAs($parentUser)
            ->post("http://{$a['tenant']->slug}.localhost/portal/parent/fee-proof", [
                'student_id' => $studentA->id,
                'fee_invoice_id' => $invoiceA->id,
                'payment_method' => 'bank_transfer',
                'transaction_reference' => 'HBL-FEE-7788',
                'amount_pkr' => 8000,
                'proof_file' => $slip,
            ]);
        $uploadRes->assertRedirect();

        $proof = StudentFeePaymentProof::where('transaction_reference', 'HBL-FEE-7788')->firstOrFail();
        $this->assertEquals('pending', $proof->status);
        Storage::disk('local')->assertExists($proof->proof_path);

        // 2. Owner verifies proof -> settles invoice & creates real FeePayment
        $this->setTenantContext($a['tenant'], $a['branch']);
        $this->actingAs($a['owner']);

        Livewire::test(ExpenseAndRefundConsole::class)
            ->set('activeTab', 'proofs')
            ->assertSee('HBL-FEE-7788')
            ->call('approveFeeProof', $proof->id)
            ->assertSee('verified');

        $this->assertEquals('approved', $proof->fresh()->status);
        $this->assertEquals('paid', $invoiceA->fresh()->status);
        $this->assertEquals(1, FeePayment::where('student_id', $studentA->id)->count());

        // 3. Income Statement (P&L) = 8,000 - 2,500 = 5,500 & Collections = 8,000
        $ledger = Livewire::test(GeneralLedgerExplorer::class)
            ->set('activeTab', 'income_statement')
            ->assertSee('8,000.00')
            ->assertSee('2,500.00')
            ->assertSee('5,500.00')
            ->set('activeTab', 'collections')
            ->assertSee('Zain Ahmed')
            ->assertSee('8,000.00');

        $ledger->call('exportIncomeStatementCsv')->assertFileDownloaded();
        $ledger->call('exportCollectionsCsv')->assertFileDownloaded();

        // 4. Student Fee Statement renders own student & returns 404 for Tenant B's student
        $stmtRes = $this->actingAs($a['owner'])
            ->get("http://{$a['tenant']->slug}.localhost/finance/students/{$studentA->id}/statement");
        $stmtRes->assertOk();
        $stmtRes->assertSee('Student Fee Statement');
        $stmtRes->assertSee('Zain Ahmed');
        $stmtRes->assertSee('INV-2026-101');
        $stmtRes->assertSee('8,000.00');

        $this->setTenantContext($b['tenant'], $b['branch']);
        $studentB = Student::create([
            'tenant_id' => $b['tenant']->id,
            'branch_id' => $b['branch']->id,
            'admission_number' => 'FB-202',
            'first_name' => 'Other',
            'last_name' => 'Tenant',
            'date_of_birth' => '2013-02-01',
            'admission_date' => '2026-04-01',
            'status' => 'active',
        ]);

        $this->actingAs($a['owner'])
            ->get("http://{$a['tenant']->slug}.localhost/finance/students/{$studentB->id}/statement")
            ->assertStatus(404);
    }
}
