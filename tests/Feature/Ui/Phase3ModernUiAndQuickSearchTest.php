<?php

namespace Tests\Feature\Ui;

use App\Core\Tenancy\PostgresTenantContext;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Finance\Models\FeeInvoice;
use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\Student\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase3ModernUiAndQuickSearchTest extends TestCase
{
    use RefreshDatabase;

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
            'brand_color' => '#0f766e',
        ]);
    }

    public function test_tenant_and_super_admin_dashboards_render_svg_icons_charts_and_command_palette(): void
    {
        $a = $this->provisionSchool('ui-alpha', 'owner@uialpha.test');
        $tenant = $a['tenant'];

        // Tenant Dashboard (English)
        $en = $this->actingAs($a['owner'])->get("http://{$tenant->slug}.localhost/?lang=en");
        $en->assertOk();
        $en->assertSee('--brand-primary: #0f766e;', false);
        $en->assertSee('id="global-search-trigger"', false);
        $en->assertSee('id="global-search-modal"', false);
        $en->assertSee('data-chart-type="bar"', false);
        $en->assertSee('Fee Collection vs Billed (Last 6 Months)');
        $en->assertSee('Fee Collection');
        $en->assertSee('Private Campus Workspace');
        $en->assertDontSee('Finance POS');
        $en->assertDontSee('PostgreSQL RLS');

        // Tenant Dashboard (Urdu RTL)
        $ur = $this->actingAs($a['owner'])->get("http://{$tenant->slug}.localhost/?lang=ur");
        $ur->assertOk();
        $ur->assertSee('<html lang="ur" dir="rtl"', false);
        $ur->assertSee('فیس وصولی');
        $ur->assertSee('نجی کیمپس ورک اسپیس');
        $ur->assertSee('فوری تلاش...');

        // Super Admin Dashboard
        $superAdmin = User::factory()->create([
            'name' => 'Platform Admin',
            'email' => 'sa.ui@educore.test',
            'is_super_admin' => true,
        ]);
        $perm = Permission::firstOrCreate(['name' => 'platform.manage_tenants', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'tenant_id' => null]);
        $role->syncPermissions([$perm]);
        setPermissionsTeamId(null);
        $superAdmin->assignRole($role);

        $saRes = $this->actingAs($superAdmin)->get('http://127.0.0.1/super-admin?lang=en');
        $saRes->assertOk();
        $saRes->assertSee('data-chart-type="bar"', false);
        $saRes->assertSee('data-chart-type="doughnut"', false);
        $saRes->assertSee('MRR PKR');
        $saRes->assertSee('Subscription Revenue (Last 6 Months)');
    }

    public function test_global_quick_search_enforces_auth_rbac_and_tenant_isolation(): void
    {
        $a = $this->provisionSchool('search-alpha', 'owner@searchalpha.test');
        $b = $this->provisionSchool('search-beta', 'owner@searchbeta.test');

        // Guest redirected
        $this->get("http://{$a['tenant']->slug}.localhost/search/quick?q=ali")->assertRedirect();

        // Seed Student & Invoice for Tenant A
        app(TenantContext::class)->setTenant($a['tenant']);
        PostgresTenantContext::set($a['tenant']->id);
        $stuA = Student::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'admission_number' => 'SA-901',
            'first_name' => 'UniqueAlpha',
            'last_name' => 'Student',
            'date_of_birth' => '2012-01-01',
            'admission_date' => '2026-04-01',
            'status' => 'active',
        ]);
        FeeInvoice::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'student_id' => $stuA->id,
            'invoice_number' => 'VCH-ALPHA-901',
            'invoice_type' => 'school_monthly',
            'billing_period' => '2026-12',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'subtotal' => 5000,
            'discount_amount' => 0,
            'late_fee_amount' => 0,
            'total_amount' => 5000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        // Seed Student for Tenant B
        app(TenantContext::class)->setTenant($b['tenant']);
        PostgresTenantContext::set($b['tenant']->id);
        Student::create([
            'tenant_id' => $b['tenant']->id,
            'branch_id' => $b['branch']->id,
            'admission_number' => 'SB-902',
            'first_name' => 'UniqueBeta',
            'last_name' => 'Student',
            'date_of_birth' => '2012-01-01',
            'admission_date' => '2026-04-01',
            'status' => 'active',
        ]);

        // Tenant A owner sees Alpha records, never Beta
        $resA = $this->actingAs($a['owner'])
            ->getJson("http://{$a['tenant']->slug}.localhost/search/quick?q=Unique");
        $resA->assertOk();
        $resA->assertSee('UniqueAlpha Student');
        $resA->assertDontSee('UniqueBeta Student');

        $invRes = $this->actingAs($a['owner'])
            ->getJson("http://{$a['tenant']->slug}.localhost/search/quick?q=VCH-ALPHA");
        $invRes->assertOk();
        $invRes->assertSee('VCH-ALPHA-901');

        // Teacher without finance.view_vouchers does NOT see invoices
        app(TenantContext::class)->setTenant($a['tenant']);
        PostgresTenantContext::set($a['tenant']->id);
        setPermissionsTeamId($a['tenant']->id);
        $teacher = User::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'name' => 'Search Teacher',
            'email' => 'teacher@searchalpha.test',
            'password' => Hash::make('StrongPass#2026'),
            'status' => 'active',
        ]);
        $perm = Permission::firstOrCreate(['name' => 'students.view', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web', 'tenant_id' => $a['tenant']->id]);
        $role->syncPermissions([$perm]);
        $teacher->assignRole($role);

        $teacherInvRes = $this->actingAs($teacher)
            ->getJson("http://{$a['tenant']->slug}.localhost/search/quick?q=VCH-ALPHA");
        $teacherInvRes->assertOk();
        $teacherInvRes->assertDontSee('VCH-ALPHA-901');

        // Super Admin searches institutes cleanly
        $superAdmin = User::factory()->create([
            'name' => 'SA Search',
            'email' => 'sa.search@educore.test',
            'is_super_admin' => true,
        ]);
        $saRes = $this->actingAs($superAdmin)
            ->getJson('http://127.0.0.1/search/quick?q=search-beta');
        $saRes->assertOk();
        $saRes->assertSee('Search-beta School');
    }
}
