<?php

namespace App\Http\Controllers;

use App\Core\Tenancy\TenantContext;
use App\Modules\Finance\Models\FeeInvoice;
use App\Modules\Institute\Models\Tenant;
use App\Modules\Student\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenant = app(TenantContext::class)->getTenant();
        $q = trim((string) $request->query('q', ''));
        $qLower = strtolower($q);

        $results = [];

        if ($tenant) {
            $pages = array_filter([
                ['title' => __('sms.sidebar.dashboard'), 'subtitle' => __('sms.sidebar.overview'), 'url' => route('home'), 'allowed' => true],
                ['title' => __('sms.nav.academic_setup'), 'subtitle' => __('sms.sidebar.academics_students'), 'url' => route('tenant.academics.setup'), 'allowed' => $user->can('academics.manage')],
                ['title' => __('sms.students.title'), 'subtitle' => __('sms.sidebar.academics_students'), 'url' => route('tenant.students.index'), 'allowed' => $user->can('students.view')],
                ['title' => __('sms.students.new_admission'), 'subtitle' => __('sms.sidebar.academics_students'), 'url' => route('tenant.students.create'), 'allowed' => $user->can('students.create')],
                ['title' => __('sms.nav.finance_pos'), 'subtitle' => __('sms.sidebar.finance_group'), 'url' => route('tenant.finance.terminal'), 'allowed' => $user->can('finance.collect_fee')],
                ['title' => __('sms.dashboard.vouchers'), 'subtitle' => __('sms.sidebar.finance_group'), 'url' => route('tenant.finance.vouchers'), 'allowed' => $user->can('finance.manage_structures')],
                ['title' => __('sms.nav.ledger'), 'subtitle' => __('sms.sidebar.finance_group'), 'url' => route('tenant.finance.ledger'), 'allowed' => $user->can('finance.view_vouchers')],
                ['title' => __('sms.nav.expenses_refunds'), 'subtitle' => __('sms.sidebar.finance_group'), 'url' => route('tenant.finance.operations'), 'allowed' => $user->can('finance.manage_structures')],
                ['title' => __('sms.nav.campuses'), 'subtitle' => __('sms.sidebar.admin_group'), 'url' => route('tenant.settings.branches'), 'allowed' => $user->can('branch.manage') || $user->can('institute.edit_settings')],
                ['title' => __('sms.nav.institute_settings'), 'subtitle' => __('sms.sidebar.admin_group'), 'url' => route('tenant.settings.institute'), 'allowed' => $user->can('institute.edit_settings')],
                ['title' => __('sms.nav.my_billing'), 'subtitle' => __('sms.sidebar.admin_group'), 'url' => route('tenant.settings.billing'), 'allowed' => $user->can('institute.edit_settings')],
                ['title' => __('sms.nav.staff_roles'), 'subtitle' => __('sms.sidebar.admin_group'), 'url' => route('tenant.staff.index'), 'allowed' => $user->can('institute.edit_settings')],
            ], fn ($p) => $p['allowed']);

            $matchedPages = array_values(array_filter($pages, function ($p) use ($qLower) {
                return $qLower === '' || str_contains(strtolower($p['title']), $qLower) || str_contains(strtolower($p['subtitle']), $qLower);
            }));

            foreach (array_slice($matchedPages, 0, $qLower === '' ? 6 : 5) as $p) {
                $results[] = [
                    'type' => 'page',
                    'title' => $p['title'],
                    'subtitle' => $p['subtitle'],
                    'url' => $p['url'],
                ];
            }

            if (mb_strlen($q) >= 2 && $user->can('students.view')) {
                $students = Student::where('tenant_id', $tenant->id)
                    ->where(function ($query) use ($q) {
                        $query->where('first_name', 'ILIKE', "%{$q}%")
                            ->orWhere('last_name', 'ILIKE', "%{$q}%")
                            ->orWhere('admission_number', 'ILIKE', "%{$q}%");
                    })
                    ->limit(5)
                    ->get();

                foreach ($students as $s) {
                    $results[] = [
                        'type' => 'student',
                        'title' => $s->full_name,
                        'subtitle' => "Admission #: {$s->admission_number}",
                        'url' => route('tenant.finance.student-statement', $s->id),
                    ];
                }
            }

            if (mb_strlen($q) >= 2 && $user->can('finance.view_vouchers')) {
                $invoices = FeeInvoice::with('student')
                    ->where('tenant_id', $tenant->id)
                    ->where('invoice_number', 'ILIKE', "%{$q}%")
                    ->limit(5)
                    ->get();

                foreach ($invoices as $inv) {
                    $results[] = [
                        'type' => 'invoice',
                        'title' => $inv->invoice_number,
                        'subtitle' => ($inv->student?->full_name ?? 'Student') . ' — PKR ' . number_format((float) $inv->total_amount, 0),
                        'url' => route('tenant.finance.voucher-print', $inv->id),
                    ];
                }
            }
        } elseif ($user->isSuperAdmin()) {
            $pages = [
                ['title' => __('sms.nav.tenants'), 'subtitle' => __('sms.sidebar.platform_group'), 'url' => route('super-admin.dashboard')],
                ['title' => __('sms.nav.plans'), 'subtitle' => __('sms.sidebar.platform_group'), 'url' => route('super-admin.plans')],
                ['title' => __('sms.nav.billing'), 'subtitle' => __('sms.sidebar.platform_group'), 'url' => route('super-admin.billing')],
                ['title' => __('sms.sidebar.audit_logs'), 'subtitle' => __('sms.sidebar.platform_group'), 'url' => route('super-admin.audit-logs')],
                ['title' => __('sms.sidebar.onboard_institute'), 'subtitle' => __('sms.sidebar.platform_group'), 'url' => route('onboarding.index')],
            ];

            foreach ($pages as $p) {
                if ($qLower === '' || str_contains(strtolower($p['title']), $qLower)) {
                    $results[] = [
                        'type' => 'page',
                        'title' => $p['title'],
                        'subtitle' => $p['subtitle'],
                        'url' => $p['url'],
                    ];
                }
            }

            if (mb_strlen($q) >= 2) {
                $tenants = Tenant::where('name', 'ILIKE', "%{$q}%")
                    ->orWhere('slug', 'ILIKE', "%{$q}%")
                    ->limit(5)
                    ->get();

                foreach ($tenants as $t) {
                    $results[] = [
                        'type' => 'tenant',
                        'title' => $t->name,
                        'subtitle' => "{$t->slug} · " . ucfirst($t->status),
                        'url' => route('super-admin.dashboard', ['q' => $t->slug]),
                    ];
                }
            }
        }

        return response()->json(['results' => $results]);
    }
}
