<?php

namespace Tests\Feature\Institute;

use App\Core\Tenancy\PostgresTenantContext;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Institute\Livewire\BranchManager;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\Student\Models\Student;
use App\Modules\SuperAdmin\Models\SubscriptionPlan;
use App\Modules\SuperAdmin\Models\TenantSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    private function provisionInstitute(string $slug, string $email, int $maxBranches = 2): array
    {
        $provisioned = (new TenantProvisioningService())->provision([
            'name' => ucfirst($slug) . ' School',
            'slug' => $slug,
            'type' => 'school',
            'city' => 'Lahore',
            'owner_name' => 'Owner ' . $slug,
            'owner_email' => $email,
            'owner_password' => 'StrongPass123!',
            'branch_name' => 'Main Campus',
        ]);

        $plan = SubscriptionPlan::where('code', 'growth')->firstOrFail();
        $plan->update(['max_branches' => $maxBranches]);

        TenantSubscription::withoutGlobalScopes()
            ->where('tenant_id', $provisioned['tenant']->id)
            ->update(['custom_max_branches' => $maxBranches]);

        return $provisioned;
    }

    private function setTenantContext(Tenant $tenant, Branch $branch): void
    {
        app(TenantContext::class)->setTenant($tenant);
        app(TenantContext::class)->setBranch($branch);
        PostgresTenantContext::set($tenant->id);
        setPermissionsTeamId($tenant->id);
    }

    public function test_owner_can_view_page_create_edit_toggle_and_delete_campus_with_quota_and_safety_guards(): void
    {
        $p = $this->provisionInstitute('campus-alpha', 'owner.alpha@educore.test', 2);
        $tenant = $p['tenant'];
        $mainBranch = $p['branch'];
        $owner = $p['owner'];

        $this->setTenantContext($tenant, $mainBranch);

        // Route & sidebar link visible in English & Urdu
        $page = $this->actingAs($owner)->get("http://{$tenant->slug}.localhost/settings/branches");
        $page->assertOk();
        $page->assertSee('Campuses &amp; Branches', false);
        $page->assertSee('1 / 2 Campuses Used');

        $urPage = $this->actingAs($owner)->get("http://{$tenant->slug}.localhost/settings/branches?lang=ur");
        $urPage->assertOk();
        $urPage->assertSee('<html lang="ur" dir="rtl"', false);
        $urPage->assertSee('کیمپس اور برانچز');

        // Re-apply context & English locale after Urdu HTTP request
        app()->setLocale('en');
        $this->setTenantContext($tenant, $mainBranch);
        $this->actingAs($owner);

        // Duplicate code rejected cleanly (no aborted PG transaction)
        Livewire::test(BranchManager::class)
            ->set('name', 'Duplicate Main')
            ->set('code', 'MAIN-01')
            ->set('city', 'Lahore')
            ->call('saveBranch')
            ->assertSee('already used in your institute');

        // Create second campus within quota (2/2)
        Livewire::test(BranchManager::class)
            ->set('name', 'Johar Town Campus')
            ->set('code', 'jt-02')
            ->set('city', 'Lahore')
            ->set('phone', '+923001112233')
            ->set('address', 'Block G, Johar Town')
            ->call('saveBranch')
            ->assertSee('Johar Town Campus')
            ->assertSee('2 / 2 Campuses Used');

        $second = Branch::where('tenant_id', $tenant->id)->where('code', 'JT-02')->firstOrFail();

        // Exceeding quota fails gracefully with friendly error
        Livewire::test(BranchManager::class)
            ->set('name', 'DHA Campus')
            ->set('code', 'DHA-03')
            ->set('city', 'Lahore')
            ->call('saveBranch')
            ->assertSee('Branch quota exceeded (2/2)');

        // Edit second campus
        Livewire::test(BranchManager::class)
            ->call('editBranch', $second->id)
            ->set('name', 'Johar Town Senior Campus')
            ->set('city', 'Lahore')
            ->call('saveBranch')
            ->assertSee('Johar Town Senior Campus');

        $this->assertEquals('Johar Town Senior Campus', $second->fresh()->name);

        // Main campus cannot be deactivated or deleted
        Livewire::test(BranchManager::class)
            ->call('toggleStatus', $mainBranch->id)
            ->assertSee('Main Campus cannot be deactivated')
            ->call('deleteBranch', $mainBranch->id)
            ->assertSee('Main Campus cannot be deleted');

        // Toggle second campus inactive then active
        Livewire::test(BranchManager::class)
            ->call('toggleStatus', $second->id)
            ->assertSee('has been deactivated');
        $this->assertEquals('inactive', $second->fresh()->status);

        Livewire::test(BranchManager::class)
            ->call('toggleStatus', $second->id)
            ->assertSee('is now active');
        $this->assertEquals('active', $second->fresh()->status);

        // Cannot delete campus with assigned student
        $student = Student::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $second->id,
            'admission_number' => 'JT-001',
            'first_name' => 'Ali',
            'last_name' => 'Khan',
            'date_of_birth' => '2012-01-01',
            'admission_date' => '2026-04-01',
            'status' => 'active',
        ]);

        Livewire::test(BranchManager::class)
            ->call('deleteBranch', $second->id)
            ->assertSee('Cannot delete campus with 0 staff and 1 students assigned');

        // Remove student -> delete unused secondary campus cleanly
        $student->forceDelete();

        Livewire::test(BranchManager::class)
            ->call('deleteBranch', $second->id)
            ->assertSee('removed successfully');

        $this->assertSoftDeleted('branches', ['id' => $second->id]);
    }

    public function test_unauthorized_role_and_cross_tenant_branch_access_are_blocked(): void
    {
        $a = $this->provisionInstitute('tenant-a', 'owner.a@educore.test', 3);
        $b = $this->provisionInstitute('tenant-b', 'owner.b@educore.test', 3);

        // Teacher without branch.manage or institute.edit_settings gets 403
        $this->setTenantContext($a['tenant'], $a['branch']);
        $teacher = User::create([
            'tenant_id' => $a['tenant']->id,
            'branch_id' => $a['branch']->id,
            'name' => 'Teacher User',
            'email' => 'teacher.a@educore.test',
            'password' => Hash::make('StrongPass123!'),
            'status' => 'active',
        ]);
        $perm = Permission::firstOrCreate(['name' => 'students.view', 'guard_name' => 'web']);
        $teacherRole = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web', 'tenant_id' => $a['tenant']->id]);
        $teacherRole->syncPermissions([$perm]);
        $teacher->assignRole($teacherRole);

        $this->actingAs($teacher)
            ->get("http://{$a['tenant']->slug}.localhost/settings/branches")
            ->assertForbidden();

        // Owner A cannot edit, toggle, or delete Tenant B's branch
        $this->setTenantContext($b['tenant'], $b['branch']);
        $bSecond = Branch::create([
            'tenant_id' => $b['tenant']->id,
            'name' => 'Tenant B Branch 2',
            'code' => 'TB-02',
            'city' => 'Karachi',
            'is_main' => false,
            'status' => 'active',
        ]);

        $this->setTenantContext($a['tenant'], $a['branch']);
        $this->actingAs($a['owner']);

        Livewire::test(BranchManager::class)
            ->call('deleteBranch', $bSecond->id)
            ->assertNotFound();

        $this->setTenantContext($b['tenant'], $b['branch']);
        $this->assertNotNull(Branch::find($bSecond->id));
    }
}
