<?php

namespace Tests\Feature;

use App\Core\Printing\Drivers\BrowsershotDriver;
use App\Core\Tenancy\PostgresTenantContext;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Academic\Models\School\AcademicSession;
use App\Modules\Academic\Models\School\SchoolClass;
use App\Modules\Academic\Models\School\SchoolSection;
use App\Modules\Academic\Models\Subject;
use App\Modules\Exam\Models\ExamMark;
use App\Modules\Exam\Models\ExamPaper;
use App\Modules\Exam\Models\ExamResult;
use App\Modules\Exam\Models\ExamTerm;
use App\Modules\Exam\Models\GradingScale;
use App\Modules\Finance\Livewire\FeeStructureManager;
use App\Modules\Finance\Models\FeeCategory;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\Finance\Models\FeeStructureItem;
use App\Modules\Institute\Models\Branch;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Institute\Services\TenantProvisioningService;
use App\Modules\Student\Models\Student;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PdfAndFeeStructureRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $provisioned = app(TenantProvisioningService::class)->provision([
            'name' => 'Regression Test Campus',
            'slug' => 'tenant-a-rc',
            'type' => 'hybrid',
            'owner_name' => 'Owner A',
            'owner_email' => 'owner-a@tenant-a-rc.test',
            'owner_password' => 'StrongPass123!',
        ]);

        $this->tenant = $provisioned['tenant'];
        $this->branch = $provisioned['branch'];

        app(TenantContext::class)->setTenant($this->tenant, $this->branch);
        app(PostgresTenantContext::class)->set($this->tenant->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);

        $this->owner = User::where('email', 'owner-a@tenant-a-rc.test')->firstOrFail();
    }

    public function test_fee_structure_manager_auto_fills_category_validates_items_and_sanitizes_errors(): void
    {
        $this->actingAs($this->owner);

        $component = Livewire::test(FeeStructureManager::class)
            ->assertSet('structureItems.0.fee_category_id', null)
            ->set('categoryCode', 'TUITION')
            ->set('categoryName', 'Monthly Tuition Fee')
            ->call('createCategory')
            ->assertSet('successMessage', 'Fee Category created successfully!');

        $category = FeeCategory::where('tenant_id', $this->tenant->id)
            ->where('code', 'TUITION')
            ->firstOrFail();

        $component->assertSet('structureItems.0.fee_category_id', $category->id);

        // Duplicate category code must return a sanitized error with zero SQL/host/DB leak
        $component
            ->set('categoryCode', 'TUITION')
            ->set('categoryName', 'Duplicate Tuition')
            ->call('createCategory')
            ->assertSet('errorMessage', 'Failed to create fee category. Please check that the category code is unique and try again.');

        $errorMessage = (string) $component->get('errorMessage');
        $this->assertStringNotContainsString('SQLSTATE', $errorMessage);
        $this->assertStringNotContainsString('pgsql', $errorMessage);
        $this->assertStringNotContainsString('127.0.0.1', $errorMessage);

        // Invalid amount <= 0 returns clean validation error
        $component
            ->set('structureName', 'Grade 9 Monthly Plan')
            ->set('structureItems.0.amount', 0)
            ->call('createStructure')
            ->assertSet('errorMessage', 'Please enter a positive amount for item #1.');

        // Valid structure creation persists header and item
        $component
            ->set('structureName', 'Grade 9 Monthly Plan')
            ->set('structureItems.0.fee_category_id', $category->id)
            ->set('structureItems.0.amount', 12000)
            ->call('createStructure')
            ->assertSet('successMessage', 'Fee Structure created successfully!');

        $structure = FeeStructure::where('tenant_id', $this->tenant->id)
            ->where('name', 'Grade 9 Monthly Plan')
            ->firstOrFail();

        $this->assertTrue(
            FeeStructureItem::where('tenant_id', $this->tenant->id)
                ->where('fee_structure_id', $structure->id)
                ->where('fee_category_id', $category->id)
                ->where('amount', 12000)
                ->exists()
        );
    }

    public function test_bilingual_report_card_renders_html_pdf_and_enforces_tenant_isolation(): void
    {
        $session = AcademicSession::create([
            'tenant_id' => $this->tenant->id,
            'name' => '2026-2027',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $class = SchoolClass::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Grade 9',
            'numeric_level' => 9,
            'display_order' => 9,
        ]);

        $section = SchoolSection::create([
            'tenant_id' => $this->tenant->id,
            'school_class_id' => $class->id,
            'name' => 'Iqbal',
            'capacity' => 30,
        ]);

        $subject = Subject::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Mathematics',
            'code' => 'MATH-9',
            'type' => 'theory',
        ]);

        $student = Student::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'admission_number' => 'RC-2026-001',
            'first_name' => 'Ayesha',
            'last_name' => 'Khan',
            'date_of_birth' => '2012-05-15',
            'admission_date' => '2026-04-01',
            'gender' => 'female',
            'status' => 'active',
        ]);

        $scale = GradingScale::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Standard Scale',
            'scale_type' => 'percentage',
            'is_default' => true,
        ]);

        $term = ExamTerm::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'academic_session_id' => $session->id,
            'grading_scale_id' => $scale->id,
            'name' => 'Mid-Term 2026',
            'term_type' => 'midterm',
            'weightage_percentage' => 100,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'status' => 'published',
        ]);

        $paper = ExamPaper::create([
            'tenant_id' => $this->tenant->id,
            'exam_term_id' => $term->id,
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'exam_date' => '2026-10-05',
            'start_time' => '09:00',
            'end_time' => '12:00',
            'max_marks' => 100,
            'passing_marks' => 40,
        ]);

        ExamMark::create([
            'tenant_id' => $this->tenant->id,
            'exam_paper_id' => $paper->id,
            'student_id' => $student->id,
            'school_section_id' => $section->id,
            'marks_obtained' => 88,
            'is_absent' => false,
            'entered_by_user_id' => $this->owner->id,
            'status' => 'verified',
        ]);

        $result = ExamResult::create([
            'tenant_id' => $this->tenant->id,
            'exam_term_id' => $term->id,
            'school_section_id' => $section->id,
            'student_id' => $student->id,
            'total_max_marks' => 100,
            'total_obtained_marks' => 88,
            'percentage' => 88.00,
            'grade_letter' => 'A',
            'gpa' => 3.80,
            'section_rank' => 1,
            'result_status' => 'pass',
            'published_at' => now(),
        ]);

        // English HTML Report Card
        $enHtml = $this->actingAs($this->owner)
            ->get("http://{$this->tenant->slug}.educore.test/exams/report-card/{$result->id}");
        $enHtml->assertOk();
        $enHtml->assertSee('Ayesha Khan');
        $enHtml->assertSee('Mathematics');
        $enHtml->assertSee('Official Academic Report Card');

        // Urdu RTL HTML Report Card
        $urHtml = $this->actingAs($this->owner)
            ->get("http://{$this->tenant->slug}.educore.test/exams/report-card/{$result->id}?lang=ur");
        $urHtml->assertOk();
        $urHtml->assertSee('dir="rtl"', false);
        $urHtml->assertSee('تعلیمی رزلٹ کارڈ');

        // Real Chromium PDF generation (English + Urdu)
        if (app(BrowsershotDriver::class)->isAvailable()) {
            $enPdf = $this->actingAs($this->owner)
                ->get("http://{$this->tenant->slug}.educore.test/exams/report-card/{$result->id}?format=pdf");
            $enPdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $enPdf->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', $enPdf->getContent());

            $urPdf = $this->actingAs($this->owner)
                ->get("http://{$this->tenant->slug}.educore.test/exams/report-card/{$result->id}?lang=ur&format=pdf");
            $urPdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $urPdf->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', $urPdf->getContent());
        }

        // Cross-tenant isolation check (Tenant B must get 404)
        $provisionedB = app(TenantProvisioningService::class)->provision([
            'name' => 'Other Campus',
            'slug' => 'tenant-b-rc',
            'type' => 'school',
            'owner_name' => 'Owner B',
            'owner_email' => 'owner-b@tenant-b-rc.test',
            'owner_password' => 'StrongPass123!',
        ]);
        $tenantB = $provisionedB['tenant'];
        $branchB = $provisionedB['branch'];

        app(TenantContext::class)->setTenant($tenantB, $branchB);
        app(PostgresTenantContext::class)->set($tenantB->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantB->id);

        $ownerB = User::where('email', 'owner-b@tenant-b-rc.test')->firstOrFail();
        $ownerB->assignRole(Role::where('name', 'institute_owner')->where('guard_name', 'web')->firstOrFail());

        $crossTenant = $this->actingAs($ownerB)
            ->get("http://{$tenantB->slug}.educore.test/exams/report-card/{$result->id}");
        $crossTenant->assertNotFound();
    }
}
