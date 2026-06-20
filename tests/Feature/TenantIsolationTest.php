<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\PlatformModule;
use App\Models\HRM\AdvanceRequest;
use App\Models\HRM\AdvanceRequestDocument;
use App\Models\HRM\AdvancePolicy;
use App\Models\HRM\AttendanceCorrectionRequest;
use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\Contract;
use App\Models\HRM\Department;
use App\Models\HRM\Employee;
use App\Models\HRM\EmployeeDocument;
use App\Models\HRM\LeaveBalance;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\LeaveType;
use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollPeriod;
use App\Models\HRM\PayrollApproval;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollItem;
use App\Models\HRM\PayrollRun;
use App\Models\HRM\Payslip;
use App\Models\HRM\Timesheet;
use App\Models\SubscriptionPlan;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\ModuleSubscriptionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ngo_admin_cannot_select_another_organization_context(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('admin.users.index', ['organization_id' => $secondOrganization->id]))
            ->assertForbidden();
    }

    public function test_ngo_admin_cannot_update_user_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $otherTenantUser = User::factory()->create([
            'organization_id' => $secondOrganization->id,
            'role' => 'Employee',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->put(route('admin.users.update', $otherTenantUser), [
                'name' => 'Changed User',
                'email' => $otherTenantUser->email,
                'role' => 'Employee',
            ])
            ->assertNotFound();
    }

    public function test_super_admin_can_manage_platform_organizations(): void
    {
        $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => 1,
            'role' => 'Super Admin',
        ]);

        $this
            ->actingAs($superAdmin)
            ->get(route('admin.organizations.index'))
            ->assertOk();
    }

    public function test_super_admin_can_open_platform_console_pages(): void
    {
        $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => 1,
            'role' => 'Super Admin',
        ]);

        $routes = [
            'admin.platform.overview',
            'admin.platform.subscriptions',
            'admin.platform.security',
            'admin.platform.users',
            'admin.platform.system',
            'admin.platform.reports',
        ];

        foreach ($routes as $route) {
            $this
                ->actingAs($superAdmin)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_super_admin_does_not_normally_manage_ngo_operations(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);

        $blockedRoutes = [
            'admin.users.index',
            'self-service.index',
            'hrm.employees.index',
            'hrm.leave-requests.index',
            'hrm.attendance.index',
            'hrm.timesheets.index',
            'payroll.salary-setup.index',
            'payroll.runs.index',
            'advance-retirement.index',
            'reports.index',
        ];

        foreach ($blockedRoutes as $route) {
            $this
                ->actingAs($superAdmin)
                ->get(route($route))
                ->assertForbidden();
        }

        $this
            ->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.platform.overview'));
    }

    public function test_super_admin_menu_is_limited_to_platform_context(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);

        $this
            ->actingAs($superAdmin)
            ->get(route('admin.platform.overview'))
            ->assertOk()
            ->assertSee('Platform')
            ->assertSee('Super Admin Console')
            ->assertDontSee('Employee Portal')
            ->assertDontSee('NGO Modules')
            ->assertDontSee('Workspace');
    }

    public function test_ngo_admin_menu_is_limited_to_tenant_modules(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('NGO Modules')
            ->assertSee('Workspace')
            ->assertDontSee('Employee Portal')
            ->assertDontSee('Super Admin Console')
            ->assertDontSee('Platform Users');
    }

    public function test_employee_menu_is_limited_to_employee_portal(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-MENU-001', 'Menu Scope Employee');
        $employeeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);

        $this
            ->actingAs($employeeUser)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('Employee Portal')
            ->assertSee('Payroll &amp; Payslips', false)
            ->assertDontSee('NGO Modules')
            ->assertDontSee('Workspace')
            ->assertDontSee('Super Admin Console')
            ->assertDontSee('Organization Users');
    }

    public function test_ngo_admin_cannot_open_platform_console(): void
    {
        [$firstOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        foreach ([
            'admin.platform.overview',
            'admin.platform.users',
            'admin.platform.subscriptions',
            'admin.platform.security',
            'admin.platform.system',
            'admin.platform.reports',
        ] as $route) {
            $this
                ->actingAs($ngoAdmin)
                ->get(route($route))
                ->assertForbidden();
        }
    }

    public function test_ngo_admin_can_manage_organization_users_only(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);
        $ownUser = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'Employee',
            'name' => 'Own User',
        ]);
        $otherUser = User::factory()->create([
            'organization_id' => $secondOrganization->id,
            'role' => 'Employee',
            'name' => 'Other User',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Organization Users')
            ->assertSee($ownUser->name)
            ->assertDontSee($otherUser->name);

        $this
            ->actingAs($ngoAdmin)
            ->put(route('admin.users.update', $otherUser), [
                'name' => 'Changed Other User',
                'email' => $otherUser->email,
                'role' => 'Employee',
            ])
            ->assertNotFound();
    }

    public function test_project_catalog_is_scoped_to_current_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ownProject = Project::create([
            'organization_id' => $firstOrganization->id,
            'code' => 'OWN-PRJ',
            'name' => 'Own NGO Project',
            'donor' => 'Own Donor',
            'status' => 'Active',
        ]);
        ProjectActivity::create([
            'organization_id' => $firstOrganization->id,
            'project_id' => $ownProject->id,
            'name' => 'Own NGO Activity',
            'status' => 'Active',
        ]);

        $otherProject = Project::create([
            'organization_id' => $secondOrganization->id,
            'code' => 'OTHER-PRJ',
            'name' => 'Other NGO Project',
            'donor' => 'Other Donor',
            'status' => 'Active',
        ]);
        ProjectActivity::create([
            'organization_id' => $secondOrganization->id,
            'project_id' => $otherProject->id,
            'name' => 'Other NGO Activity',
            'status' => 'Active',
        ]);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('projects.index', ['section' => 'projects']))
            ->assertOk()
            ->assertSee('Own NGO Project')
            ->assertDontSee('Other NGO Project');

        $this
            ->actingAs($ngoAdmin)
            ->get(route('projects.index', ['section' => 'activities']))
            ->assertOk()
            ->assertSee('Own NGO Activity')
            ->assertDontSee('Other NGO Activity');

        $employee = $this->employee($firstOrganization->id, 'EMP-PROJ-001', 'Project Scope Employee');
        $employeeUser = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);

        $this
            ->actingAs($employeeUser)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('Own NGO Project')
            ->assertSee('Own NGO Activity')
            ->assertDontSee('Other NGO Project')
            ->assertDontSee('Other NGO Activity');
    }

    public function test_ngo_admin_can_manage_only_own_project_catalog(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $manager = $this->employee($firstOrganization->id, 'EMP-PRJ-001', 'Project Manager');
        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->post(route('projects.store'), [
                'code' => 'PRJ-OWN-001',
                'name' => 'Own Managed Project',
                'donor' => 'Own Donor',
                'manager_employee_id' => $manager->id,
                'status' => 'Active',
                'start_date' => '2026-07-01',
                'end_date' => '2026-12-31',
                'budget' => 1000000,
                'spent' => 250000,
                'progress' => 25,
                'description' => 'Tenant-scoped project.',
            ])
            ->assertRedirect(route('projects.index', ['section' => 'projects']));

        $project = Project::where('organization_id', $firstOrganization->id)
            ->where('code', 'PRJ-OWN-001')
            ->firstOrFail();

        $this
            ->actingAs($ngoAdmin)
            ->put(route('projects.update', $project), [
                'code' => 'PRJ-OWN-001',
                'name' => 'Own Managed Project Updated',
                'donor' => 'Own Donor',
                'manager_employee_id' => $manager->id,
                'status' => 'Active',
                'start_date' => '2026-07-01',
                'end_date' => '2026-12-31',
                'budget' => 1000000,
                'spent' => 350000,
                'progress' => 35,
                'description' => 'Updated tenant-scoped project.',
            ])
            ->assertRedirect(route('projects.index', ['section' => 'projects']));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'organization_id' => $firstOrganization->id,
            'name' => 'Own Managed Project Updated',
            'progress' => 35,
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->post(route('projects.activities.store'), [
                'project_id' => $project->id,
                'code' => 'ACT-001',
                'name' => 'Own Managed Activity',
                'budget_line' => 'Community meetings',
                'location' => 'Ilala',
                'status' => 'Planned',
                'start_date' => '2026-07-05',
                'end_date' => '2026-07-05',
            ])
            ->assertRedirect(route('projects.index', ['section' => 'activities']));

        $activity = ProjectActivity::where('organization_id', $firstOrganization->id)
            ->where('name', 'Own Managed Activity')
            ->firstOrFail();

        $this
            ->actingAs($ngoAdmin)
            ->put(route('projects.activities.update', $activity), [
                'project_id' => $project->id,
                'code' => 'ACT-001',
                'name' => 'Own Managed Activity Updated',
                'budget_line' => 'Community meetings',
                'location' => 'Kinondoni',
                'status' => 'Scheduled',
                'start_date' => '2026-07-06',
                'end_date' => '2026-07-06',
            ])
            ->assertRedirect(route('projects.index', ['section' => 'activities']));

        $this->assertDatabaseHas('project_activities', [
            'id' => $activity->id,
            'organization_id' => $firstOrganization->id,
            'name' => 'Own Managed Activity Updated',
            'location' => 'Kinondoni',
        ]);

        $otherProject = Project::create([
            'organization_id' => $secondOrganization->id,
            'code' => 'PRJ-OTHER-001',
            'name' => 'Other Managed Project',
            'status' => 'Active',
        ]);
        $otherActivity = ProjectActivity::create([
            'organization_id' => $secondOrganization->id,
            'project_id' => $otherProject->id,
            'name' => 'Other Managed Activity',
            'status' => 'Planned',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->put(route('projects.update', $otherProject), [
                'code' => 'PRJ-OTHER-001',
                'name' => 'Changed Other Project',
                'status' => 'Active',
            ])
            ->assertNotFound();

        $this
            ->actingAs($ngoAdmin)
            ->put(route('projects.activities.update', $otherActivity), [
                'project_id' => $otherProject->id,
                'name' => 'Changed Other Activity',
                'status' => 'Planned',
            ])
            ->assertNotFound();
    }

    public function test_tenant_finance_user_can_open_advance_retirement_module_placeholder(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('advance-retirement.index'))
            ->assertOk()
            ->assertSee('Advance Request & Retirement')
            ->assertSee('Advance Register')
            ->assertSee('Supervisor Approval')
            ->assertSee('Awaiting Payment');
    }

    public function test_finance_user_can_process_advance_request_workflow(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-ADV-001', 'Advance Employee');
        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $supervisor = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Supervisor',
        ]);
        $supervisorEmployee = $this->employee($organization->id, 'EMP-ADV-SUP', 'Advance Supervisor');
        $supervisor->update(['email' => $supervisorEmployee->email]);
        $employee->update(['supervisor_id' => $supervisorEmployee->id]);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.store'), [
                'employee_id' => $employee->id,
                'purpose' => 'Field travel advance',
                'category' => 'Travel',
                'project' => 'Nutrition Grant',
                'funding_source' => 'UNICEF',
                'activity' => 'Community nutrition outreach',
                'budget_line' => 'Field travel',
                'activity_location' => 'Kigamboni',
                'start_date' => '2026-06-17',
                'end_date' => '2026-06-19',
                'participants' => '3 staff, 15 community volunteers',
                'amount_requested' => 500000,
                'requested_date' => '2026-06-13',
                'needed_by' => '2026-06-16',
                'notes' => 'Transport and meals.',
                'supporting_documents' => [
                    UploadedFile::fake()->create('concept-note.pdf', 80, 'application/pdf'),
                ],
                'submit_action' => 'submit',
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $advance = AdvanceRequest::where('organization_id', $organization->id)->firstOrFail();

        $this->assertSame('Submitted', $advance->status);

        $this
            ->actingAs($supervisor)
            ->post(route('advance-retirement.approve', $advance), [
                'amount_approved' => 450000,
                'budget_available' => 500000,
                'retirement_due_date' => '2026-06-30',
                'supervisor_comment' => 'Recommended for field delivery.',
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $this->assertSame('Approved', $advance->fresh()->status);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.mark-paid', $advance->fresh()), [
                'payment_date' => '2026-06-16',
                'payment_method' => 'Bank Transfer',
                'payment_reference' => 'BNK-001',
                'payment_proof' => UploadedFile::fake()->create('payment-proof.pdf', 40, 'application/pdf'),
            ])
            ->assertRedirect(route('advance-retirement.index'));

        AdvanceRequestDocument::create([
            'organization_id' => $organization->id,
            'advance_request_id' => $advance->id,
            'document_type' => 'Receipt',
            'title' => 'Retirement Evidence',
            'file_path' => 'advance-documents/test/receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'uploaded_by' => $financeUser->id,
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.retire', $advance->fresh()), [
                'amount_retired' => 450000,
                'retirement_notes' => 'Receipts verified.',
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $this->assertDatabaseHas('advance_requests', [
            'id' => $advance->id,
            'status' => 'Retired',
            'amount_approved' => 450000,
            'amount_retired' => 450000,
            'funding_source' => 'UNICEF',
            'activity' => 'Community nutrition outreach',
            'budget_line' => 'Field travel',
            'payment_method' => 'Bank Transfer',
            'payment_reference' => 'BNK-001',
            'supervisor_comment' => 'Recommended for field delivery.',
        ]);
        $this->assertDatabaseHas('hr_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'advance.request.created',
            'auditable_type' => AdvanceRequest::class,
            'auditable_id' => $advance->id,
        ]);
        $this->assertDatabaseHas('hr_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'advance.request.supervisor_approved',
            'auditable_type' => AdvanceRequest::class,
            'auditable_id' => $advance->id,
        ]);
        $this->assertDatabaseHas('hr_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'advance.request.paid',
            'auditable_type' => AdvanceRequest::class,
            'auditable_id' => $advance->id,
        ]);
        $this->assertDatabaseHas('hr_audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'advance.request.retirement_submitted',
            'auditable_type' => AdvanceRequest::class,
            'auditable_id' => $advance->id,
        ]);
    }

    public function test_unassigned_supervisor_cannot_approve_advance_request(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-ADV-ASSIGNED', 'Assigned Advance Employee');
        $assignedSupervisorEmployee = $this->employee($organization->id, 'EMP-ADV-ASUP', 'Assigned Advance Supervisor');
        $otherSupervisorEmployee = $this->employee($organization->id, 'EMP-ADV-OSUP', 'Other Advance Supervisor');
        $employee->update(['supervisor_id' => $assignedSupervisorEmployee->id]);

        $otherSupervisor = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Supervisor',
            'email' => $otherSupervisorEmployee->email,
        ]);

        $advance = AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-ASSIGNED',
            'purpose' => 'Assigned supervisor check',
            'amount_requested' => 100000,
            'amount_approved' => 0,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($otherSupervisor)
            ->post(route('advance-retirement.approve', $advance), [
                'amount_approved' => 100000,
                'retirement_due_date' => '2026-06-30',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('advance_requests', [
            'id' => $advance->id,
            'status' => 'Submitted',
            'amount_approved' => 0,
        ]);
    }

    public function test_employee_with_advance_view_permission_only_sees_own_advances(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        DB::table('role_permissions')->updateOrInsert(
            ['role' => 'Employee', 'permission' => 'advance.view'],
            ['created_at' => now(), 'updated_at' => now()]
        );

        $employee = $this->employee($organization->id, 'EMP-ADV-OWN', 'Own Advance Employee');
        $otherEmployee = $this->employee($organization->id, 'EMP-ADV-OTHER', 'Other Advance Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);

        AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-OWN',
            'purpose' => 'Own visible advance',
            'amount_requested' => 150000,
            'amount_approved' => 0,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Submitted',
        ]);
        AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
            'request_number' => 'ADV-2026-HIDDEN',
            'purpose' => 'Hidden colleague advance',
            'amount_requested' => 250000,
            'amount_approved' => 0,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($user)
            ->get(route('advance-retirement.index'))
            ->assertOk()
            ->assertSee('Own visible advance')
            ->assertDontSee('Hidden colleague advance')
            ->assertDontSee('ADV-2026-HIDDEN');
    }

    public function test_finance_user_can_retire_multiple_advance_items_with_documents(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $employee = $this->employee($organization->id, 'EMP-ADV-ITEMS', 'Advance Items Employee');

        $advance = AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-0998',
            'purpose' => 'Workshop field advance',
            'project' => 'Health Grant',
            'amount_requested' => 300000,
            'amount_approved' => 300000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Paid',
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.retire', $advance), [
                'retirement_notes' => 'Two line items verified.',
                'retirement_items' => [
                    [
                        'item_description' => 'Transport receipts',
                        'project' => 'Health Grant',
                        'activity' => 'Field visit',
                        'amount' => 120000,
                        'document_type' => 'Receipt',
                        'document_title' => 'Transport receipt batch',
                        'document_file' => UploadedFile::fake()->create('transport.pdf', 80, 'application/pdf'),
                    ],
                    [
                        'item_description' => 'Meals receipts',
                        'project' => 'Health Grant',
                        'activity' => 'Workshop',
                        'amount' => 180000,
                        'document_type' => 'Receipt',
                        'document_title' => 'Meals receipt batch',
                        'document_file' => UploadedFile::fake()->create('meals.pdf', 90, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $advance->refresh();

        $this->assertSame('Retired', $advance->status);
        $this->assertSame('300000.00', $advance->amount_retired);
        $this->assertSame(2, $advance->retirementItems()->count());
        $this->assertSame(2, $advance->documents()->count());

        $this->assertDatabaseHas('advance_retirement_items', [
            'advance_request_id' => $advance->id,
            'item_description' => 'Transport receipts',
            'amount' => 120000,
        ]);
        $this->assertDatabaseHas('advance_retirement_items', [
            'advance_request_id' => $advance->id,
            'item_description' => 'Meals receipts',
            'amount' => 180000,
        ]);
    }

    public function test_finance_user_can_record_refunds_and_reimbursements_after_retirement(): void
    {
        Storage::fake('public');

        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $employee = $this->employee($organization->id, 'EMP-ADV-SETTLE', 'Advance Settlement Employee');

        $refundAdvance = AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-REFUND',
            'purpose' => 'Underspent activity advance',
            'project' => 'Refund Grant',
            'amount_requested' => 500000,
            'amount_approved' => 500000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Paid',
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.retire', $refundAdvance), [
                'retirement_items' => [
                    [
                        'item_description' => 'Transport receipt',
                        'amount' => 400000,
                        'document_type' => 'Receipt',
                        'document_title' => 'Transport receipt',
                        'document_file' => UploadedFile::fake()->create('transport.pdf', 80, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $refundAdvance->refresh();

        $this->assertSame('Partially Retired', $refundAdvance->status);
        $this->assertSame('100000.00', $refundAdvance->unused_balance);
        $this->assertSame(100000.0, $refundAdvance->refundDue());

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.refund', $refundAdvance), [
                'refund_amount' => 100000,
                'refund_received_at' => '2026-06-18',
                'refund_reference' => 'RF-001',
                'refund_receipt' => UploadedFile::fake()->create('refund.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $this->assertDatabaseHas('advance_requests', [
            'id' => $refundAdvance->id,
            'status' => 'Retired',
            'refund_amount' => 100000,
            'refund_reference' => 'RF-001',
        ]);
        $this->assertDatabaseHas('advance_request_documents', [
            'advance_request_id' => $refundAdvance->id,
            'document_type' => 'Refund Receipt',
            'title' => 'RF-001',
        ]);

        $reimbursementAdvance = AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-REIMB',
            'purpose' => 'Overspent activity advance',
            'project' => 'Reimbursement Grant',
            'amount_requested' => 300000,
            'amount_approved' => 300000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Paid',
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.retire', $reimbursementAdvance), [
                'retirement_items' => [
                    [
                        'item_description' => 'Venue receipt',
                        'amount' => 350000,
                        'document_type' => 'Receipt',
                        'document_title' => 'Venue receipt',
                        'document_file' => UploadedFile::fake()->create('venue.pdf', 90, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $reimbursementAdvance->refresh();

        $this->assertSame('Retired', $reimbursementAdvance->status);
        $this->assertSame('50000.00', $reimbursementAdvance->amount_overspent);
        $this->assertSame(50000.0, $reimbursementAdvance->reimbursementDue());

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.reimbursement', $reimbursementAdvance), [
                'reimbursement_amount' => 50000,
                'reimbursement_paid_at' => '2026-06-19',
                'reimbursement_reference' => 'RB-001',
                'reimbursement_proof' => UploadedFile::fake()->create('reimbursement.pdf', 60, 'application/pdf'),
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $this->assertDatabaseHas('advance_requests', [
            'id' => $reimbursementAdvance->id,
            'reimbursement_amount' => 50000,
            'reimbursement_reference' => 'RB-001',
        ]);
        $this->assertDatabaseHas('advance_request_documents', [
            'advance_request_id' => $reimbursementAdvance->id,
            'document_type' => 'Reimbursement Proof',
            'title' => 'RB-001',
        ]);
    }

    public function test_ngo_admin_can_configure_advance_policy(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->put(route('hrm.configuration.advance-policy.update'), [
                'categories' => "Travel\nWorkshop\nEmergency",
                'maximum_amount' => 750000,
                'default_retirement_days' => 10,
                'require_project' => 1,
                'block_when_overdue' => 1,
                'require_evidence_for_retirement' => 1,
            ])
            ->assertRedirect(route('hrm.configuration.index'));

        $policy = AdvancePolicy::where('organization_id', $organization->id)->firstOrFail();

        $this->assertSame(['Travel', 'Workshop', 'Emergency'], $policy->categories);
        $this->assertSame(10, $policy->default_retirement_days);
        $this->assertTrue($policy->require_project);
    }

    public function test_advance_policy_validates_maximum_amount_and_required_project(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        AdvancePolicy::forOrganization($organization->id)->update([
            'categories' => ['Travel'],
            'maximum_amount' => 100000,
            'require_project' => true,
        ]);

        $employee = $this->employee($organization->id, 'EMP-ADV-010', 'Policy Advance Employee');
        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);

        $this
            ->actingAs($financeUser)
            ->from(route('advance-retirement.index'))
            ->post(route('advance-retirement.store'), [
                'employee_id' => $employee->id,
                'purpose' => 'Too large request',
                'category' => 'Travel',
                'amount_requested' => 150000,
                'requested_date' => '2026-06-13',
            ])
            ->assertRedirect(route('advance-retirement.index'))
            ->assertSessionHasErrors(['amount_requested', 'project']);
    }

    public function test_finance_user_cannot_approve_advance_before_supervisor_recommendation(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-ADV-005', 'Unreviewed Advance Employee');
        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $advance = AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-0102',
            'purpose' => 'Unreviewed request',
            'amount_requested' => 250000,
            'amount_approved' => 0,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.approve', $advance), [
                'amount_approved' => 200000,
                'retirement_due_date' => '2026-06-30',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('advance_requests', [
            'id' => $advance->id,
            'status' => 'Submitted',
        ]);
    }

    public function test_advance_ageing_report_shows_overdue_and_project_balances(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-ADV-006', 'Ageing Advance Employee');
        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);

        AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-0200',
            'purpose' => 'Overdue field advance',
            'project' => 'Ageing Grant',
            'amount_requested' => 400000,
            'amount_approved' => 400000,
            'amount_retired' => 100000,
            'currency' => 'TZS',
            'requested_date' => '2026-05-20',
            'retirement_due_date' => now()->subDay()->toDateString(),
            'status' => 'Partially Retired',
        ]);

        AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-0201',
            'purpose' => 'Due soon travel advance',
            'project' => 'Ageing Grant',
            'amount_requested' => 200000,
            'amount_approved' => 200000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-10',
            'retirement_due_date' => now()->addDays(3)->toDateString(),
            'status' => 'Paid',
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('advance-retirement.index', ['project' => 'Ageing Grant']))
            ->assertOk()
            ->assertSee('Ageing & Retirement Report')
            ->assertSee('Overdue Follow-up')
            ->assertSee('ADV-2026-0200')
            ->assertSee('Ageing Grant')
            ->assertSee('500,000.00');
    }

    public function test_ngo_finance_user_cannot_process_advance_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $supervisor = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'Supervisor',
        ]);
        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-ADV-002', 'Other Advance Employee');
        $otherAdvance = AdvanceRequest::create([
            'organization_id' => $secondOrganization->id,
            'employee_id' => $otherEmployee->id,
            'request_number' => 'ADV-2026-0999',
            'purpose' => 'Other org request',
            'amount_requested' => 100000,
            'amount_approved' => 0,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($supervisor)
            ->post(route('advance-retirement.approve', $otherAdvance), [
                'amount_approved' => 100000,
                'retirement_due_date' => '2026-06-30',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('advance_requests', [
            'id' => $otherAdvance->id,
            'status' => 'Submitted',
        ]);
    }

    public function test_finance_user_can_upload_download_and_delete_advance_documents(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $employee = $this->employee($organization->id, 'EMP-ADV-003', 'Document Advance Employee');
        $advance = AdvanceRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-0100',
            'purpose' => 'Receipt upload test',
            'amount_requested' => 100000,
            'amount_approved' => 100000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Paid',
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('advance-retirement.documents.store', $advance), [
                'document_type' => 'Receipt',
                'title' => 'Travel Receipts',
                'document_file' => UploadedFile::fake()->create('receipts.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('advance-retirement.index'));

        $document = AdvanceRequestDocument::where('advance_request_id', $advance->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);

        $this
            ->actingAs($financeUser)
            ->get(route('advance-retirement.documents.download', $document))
            ->assertOk();

        $this
            ->actingAs($financeUser)
            ->delete(route('advance-retirement.documents.destroy', $document))
            ->assertRedirect(route('advance-retirement.index'));

        Storage::disk('local')->assertMissing($document->file_path);
        $this->assertDatabaseMissing('advance_request_documents', ['id' => $document->id]);
    }

    public function test_finance_user_cannot_download_advance_document_from_another_organization(): void
    {
        Storage::fake('public');

        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'Finance Manager',
        ]);
        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-ADV-004', 'Other Document Employee');
        $otherAdvance = AdvanceRequest::create([
            'organization_id' => $secondOrganization->id,
            'employee_id' => $otherEmployee->id,
            'request_number' => 'ADV-2026-0101',
            'purpose' => 'Other document',
            'amount_requested' => 100000,
            'amount_approved' => 100000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Paid',
        ]);
        Storage::disk('public')->put('advance-documents/other/receipt.pdf', 'receipt');
        $document = AdvanceRequestDocument::create([
            'organization_id' => $secondOrganization->id,
            'advance_request_id' => $otherAdvance->id,
            'document_type' => 'Receipt',
            'title' => 'Other Receipt',
            'file_path' => 'advance-documents/other/receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 7,
            'uploaded_by' => $financeUser->id,
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('advance-retirement.documents.download', $document))
            ->assertNotFound();
    }

    public function test_employee_can_submit_own_advance_from_self_service(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-ADV-007', 'Self Service Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);

        $this
            ->actingAs($user)
            ->post(route('self-service.advances.store'), [
                'purpose' => 'Self-service field travel',
                'category' => 'Travel',
                'project' => 'Employee Grant',
                'amount_requested' => 150000,
                'requested_date' => '2026-06-13',
                'needed_by' => '2026-06-18',
                'notes' => 'Transport to field site.',
            ])
            ->assertRedirect(route('self-service.index'));

        $this->assertDatabaseHas('advance_requests', [
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'purpose' => 'Self-service field travel',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($user)
            ->get(route('advance-retirement.index'))
            ->assertForbidden();
    }

    public function test_employee_can_manage_profile_security_and_photo_from_self_service(): void
    {
        Storage::fake('public');

        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-PRO-001', 'Profile Self Service Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);

        $this
            ->actingAs($user)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Security');

        $this
            ->actingAs($user)
            ->put(route('self-service.profile.update'), [
                'phone' => '+255 700 123 456',
                'address' => 'Plot 12, Dodoma',
                'emergency_contact' => '+255 711 000 999',
                'profile_photo' => UploadedFile::fake()->image('profile.jpg', 200, 200),
            ])
            ->assertRedirect(route('self-service.index'));

        $employee->refresh();

        $this->assertSame('+255 700 123 456', $employee->phone);
        $this->assertSame('Plot 12, Dodoma', $employee->address);
        $this->assertSame('+255 711 000 999', $employee->emergency_contact);
        $this->assertNotNull($employee->profile_photo_path);
        Storage::disk('public')->assertExists($employee->profile_photo_path);

        $this
            ->actingAs($user)
            ->put(route('self-service.two-factor.update'), [
                'current_password' => 'password',
                'two_factor_enabled' => 1,
            ])
            ->assertRedirect(route('self-service.index'));

        $this->assertTrue($user->fresh()->two_factor_enabled);

        $this
            ->actingAs($user)
            ->put(route('self-service.password.update'), [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('self-service.index'));

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_employee_can_manage_only_own_documents_from_self_service(): void
    {
        Storage::fake('public');

        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-DOC-001', 'Document Self Service Employee');
        $otherEmployee = $this->employee($organization->id, 'EMP-DOC-002', 'Other Document Self Service Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);
        Storage::disk('public')->put('employee-documents/own/passport.pdf', 'own document');
        Storage::disk('public')->put('employee-documents/other/passport.pdf', 'other document');
        Storage::disk('public')->put('contracts/own-contract.pdf', 'own contract');
        Storage::disk('public')->put('contracts/other-contract.pdf', 'other contract');

        $ownDocument = EmployeeDocument::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'document_type' => 'ID / Passport',
            'title' => 'Own Passport',
            'file_path' => 'employee-documents/own/passport.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 12,
            'uploaded_by' => $user->id,
        ]);
        $otherDocument = EmployeeDocument::create([
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
            'document_type' => 'ID / Passport',
            'title' => 'Other Passport',
            'file_path' => 'employee-documents/other/passport.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 14,
            'uploaded_by' => $user->id,
        ]);
        $ownContract = Contract::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'Active',
            'signed_contract_path' => 'contracts/own-contract.pdf',
        ]);
        $otherContract = Contract::create([
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'Active',
            'signed_contract_path' => 'contracts/other-contract.pdf',
        ]);

        $this
            ->actingAs($user)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('Employee Documents')
            ->assertSee('Own Passport')
            ->assertSee('Contracts')
            ->assertSee('HR Forms')
            ->assertDontSee('Other Passport');

        $this
            ->actingAs($user)
            ->post(route('self-service.documents.store'), [
                'document_type' => 'Certificate',
                'title' => 'Training Certificate',
                'expires_at' => '2026-12-31',
                'document_file' => UploadedFile::fake()->create('certificate.pdf', 32, 'application/pdf'),
            ])
            ->assertRedirect(route('self-service.index'));

        $this->assertDatabaseHas('employee_documents', [
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'document_type' => 'Certificate',
            'title' => 'Training Certificate',
        ]);

        $this
            ->actingAs($user)
            ->get(route('self-service.documents.download', $ownDocument))
            ->assertOk();

        $this
            ->actingAs($user)
            ->get(route('self-service.documents.download', $otherDocument))
            ->assertNotFound();

        $this
            ->actingAs($user)
            ->get(route('self-service.contracts.download', $ownContract))
            ->assertOk();

        $this
            ->actingAs($user)
            ->get(route('self-service.contracts.download', $otherContract))
            ->assertNotFound();

        $this
            ->actingAs($user)
            ->get(route('self-service.hr-forms.download', 'code-of-conduct'))
            ->assertOk();
    }

    public function test_ngo_admin_sees_structured_employee_records_page(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);
        $department = Department::create([
            'organization_id' => $organization->id,
            'name' => 'Programs',
            'code' => 'PRG',
        ]);
        $position = \App\Models\HRM\Position::create([
            'organization_id' => $organization->id,
            'department_id' => $department->id,
            'title' => 'Project Officer',
        ]);
        $supervisor = Employee::create([
            'organization_id' => $organization->id,
            'department_id' => $department->id,
            'position_id' => $position->id,
            'employee_code' => 'EMP-SUP-001',
            'full_name' => 'Program Supervisor',
            'email' => 'program.supervisor@example.test',
            'phone' => '+255 700 000 001',
            'emergency_contact' => '+255 700 000 002',
            'employment_status' => 'Active',
        ]);
        Employee::create([
            'organization_id' => $organization->id,
            'department_id' => $department->id,
            'position_id' => $position->id,
            'supervisor_id' => $supervisor->id,
            'employee_code' => 'EMP-PAGE-001',
            'full_name' => 'Employee Page Person',
            'email' => 'employee.page.person@example.test',
            'phone' => '+255 700 000 003',
            'emergency_contact' => '+255 700 000 004',
            'national_id_passport' => 'NIDA-001',
            'employment_status' => 'Active',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('hrm.employees.index'))
            ->assertOk()
            ->assertSee('Employee Records')
            ->assertSee('Personal Information')
            ->assertSee('Job Assignment')
            ->assertSee('Contact')
            ->assertSee('Employee Page Person')
            ->assertSee('Project Officer')
            ->assertSee('Program Supervisor')
            ->assertSee('Docs')
            ->assertSee('Contract');
    }

    public function test_employee_self_service_has_portal_structure_and_attendance_actions(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-PORTAL-001', 'Portal Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);

        $this
            ->actingAs($user)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('My Profile')
            ->assertSee('Leave Management')
            ->assertSee('Attendance')
            ->assertSee('Payroll &amp; Payslips', false)
            ->assertSee('Notifications')
            ->assertSee('Requests')
            ->assertSee('Clock In')
            ->assertSee('Request Correction');

        $this
            ->actingAs($user)
            ->post(route('self-service.attendance.clock-in'), [
                'gps_location' => '-6.816,39.280',
            ])
            ->assertRedirect(route('self-service.index'));

        $this->assertDatabaseHas('attendance_records', [
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'Present',
        ]);

        $this
            ->actingAs($user)
            ->post(route('self-service.attendance.clock-out'))
            ->assertRedirect(route('self-service.index'));

        $this->assertNotNull(
            AttendanceRecord::query()
                ->where('organization_id', $organization->id)
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', today())
                ->value('clock_out')
        );

        $this
            ->actingAs($user)
            ->post(route('self-service.attendance.corrections.store'), [
                'attendance_date' => '2026-06-12',
                'requested_clock_in' => '08:30',
                'requested_clock_out' => '17:00',
                'reason' => 'Forgot to clock in after field travel.',
            ])
            ->assertRedirect(route('self-service.index'));

        $this->assertDatabaseHas('attendance_correction_requests', [
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-12',
            'status' => 'Submitted',
        ]);
    }

    public function test_employee_dashboard_only_shows_own_self_service_records(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-DASH-001', 'Dashboard Employee');
        $otherEmployee = $this->employee($organization->id, 'EMP-DASH-002', 'Other Dashboard Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);
        $leaveType = LeaveType::create([
            'organization_id' => $organization->id,
            'name' => 'Annual Leave',
            'default_days' => 21,
        ]);
        LeaveBalance::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => 21,
            'used_days' => 3,
        ]);
        LeaveRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-16',
            'days_requested' => 2,
            'reason' => 'Own family appointment',
            'status' => 'Submitted',
        ]);
        LeaveRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-06-17',
            'end_date' => '2026-06-17',
            'days_requested' => 1,
            'reason' => 'Other employee leave',
            'status' => 'Submitted',
        ]);
        AttendanceRecord::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-13',
            'status' => 'Present',
        ]);
        Timesheet::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'period_start' => '2026-06-08',
            'period_end' => '2026-06-14',
            'status' => 'Submitted',
        ]);
        $period = PayrollPeriod::create([
            'organization_id' => $organization->id,
            'name' => 'June 2026',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => 'Open',
        ]);
        $run = PayrollRun::create([
            'organization_id' => $organization->id,
            'payroll_period_id' => $period->id,
            'status' => 'Approved',
            'gross_total' => 1200,
            'deduction_total' => 100,
            'net_total' => 1100,
        ]);
        $ownItem = PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1200,
            'total_allowances' => 0,
            'total_deductions' => 100,
            'total_employer_contributions' => 0,
            'gross_salary' => 1200,
            'net_salary' => 1100,
        ]);
        $otherItem = PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $otherEmployee->id,
            'basic_salary' => 9999,
            'total_allowances' => 0,
            'total_deductions' => 0,
            'total_employer_contributions' => 0,
            'gross_salary' => 9999,
            'net_salary' => 9999,
        ]);
        Payslip::create([
            'organization_id' => $organization->id,
            'payroll_item_id' => $ownItem->id,
            'employee_id' => $employee->id,
            'payslip_number' => 'PS-OWN-001',
            'generated_at' => '2026-06-13 10:00:00',
        ]);
        Payslip::create([
            'organization_id' => $organization->id,
            'payroll_item_id' => $otherItem->id,
            'employee_id' => $otherEmployee->id,
            'payslip_number' => 'PS-OTHER-001',
            'generated_at' => '2026-06-13 10:00:00',
        ]);

        $this
            ->actingAs($user)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('Personal Dashboard')
            ->assertSee('Announcements')
            ->assertSee('Pending Requests')
            ->assertSee('Leave Balance')
            ->assertSee('Attendance Summary')
            ->assertSee('Latest Payslip')
            ->assertSee('Timesheet Status')
            ->assertSee('Annual Leave')
            ->assertSee('PS-OWN-001')
            ->assertDontSee('Other employee leave')
            ->assertDontSee('PS-OTHER-001')
            ->assertDontSee('9,999.00');
    }

    public function test_employee_cannot_apply_leave_or_view_payslip_for_another_employee(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-ISO-001', 'Own Isolation Employee');
        $otherEmployee = $this->employee($organization->id, 'EMP-ISO-002', 'Other Isolation Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);
        $leaveType = LeaveType::create([
            'organization_id' => $organization->id,
            'name' => 'Annual Leave',
            'default_days' => 21,
        ]);

        $this
            ->actingAs($user)
            ->post(route('hrm.leave-requests.store'), [
                'employee_id' => $otherEmployee->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => '2026-06-22',
                'end_date' => '2026-06-23',
                'days_requested' => 2,
                'status' => 'Submitted',
                'reason' => 'Forged request',
            ])
            ->assertRedirect(route('hrm.leave-requests.index'));

        $this->assertDatabaseHas('leave_requests', [
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'reason' => 'Forged request',
            'status' => 'Submitted',
        ]);
        $this->assertDatabaseMissing('leave_requests', [
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
            'reason' => 'Forged request',
        ]);

        $period = PayrollPeriod::create([
            'organization_id' => $organization->id,
            'name' => 'June 2026',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => 'Open',
        ]);
        $run = PayrollRun::create([
            'organization_id' => $organization->id,
            'payroll_period_id' => $period->id,
            'status' => 'Approved',
            'gross_total' => 9999,
            'deduction_total' => 0,
            'net_total' => 9999,
        ]);
        $ownItem = PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1200,
            'total_allowances' => 200,
            'total_deductions' => 100,
            'total_employer_contributions' => 80,
            'gross_salary' => 1400,
            'net_salary' => 1300,
        ]);
        $otherItem = PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $otherEmployee->id,
            'basic_salary' => 9999,
            'total_allowances' => 0,
            'total_deductions' => 0,
            'total_employer_contributions' => 0,
            'gross_salary' => 9999,
            'net_salary' => 9999,
        ]);
        $ownPayslip = Payslip::create([
            'organization_id' => $organization->id,
            'payroll_item_id' => $ownItem->id,
            'employee_id' => $employee->id,
            'payslip_number' => 'PS-OWN-ISO',
            'generated_at' => now(),
        ]);
        $otherPayslip = Payslip::create([
            'organization_id' => $organization->id,
            'payroll_item_id' => $otherItem->id,
            'employee_id' => $otherEmployee->id,
            'payslip_number' => 'PS-OTHER-ISO',
            'generated_at' => now(),
        ]);

        $this
            ->actingAs($user)
            ->get(route('payroll.payslips.index', [
                'employee_id' => $otherEmployee->id,
                'month' => '2026-06',
            ]))
            ->assertOk()
            ->assertSee('PS-OWN-ISO')
            ->assertSee('1,300.00')
            ->assertSee('Download PDF')
            ->assertDontSee('PS-OTHER-ISO')
            ->assertDontSee('9,999.00');

        $this
            ->actingAs($user)
            ->get(route('payroll.payslips.show', $otherPayslip))
            ->assertForbidden();

        $ownDownload = $this
            ->actingAs($user)
            ->get(route('payroll.payslips.download', $ownPayslip))
            ->assertOk();

        $this->assertStringStartsWith('%PDF-1.4', $ownDownload->streamedContent());

        $this
            ->actingAs($user)
            ->get(route('payroll.payslips.download', $otherPayslip))
            ->assertForbidden();
    }

    public function test_ngo_admin_can_filter_the_leave_list_page(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);
        $department = Department::create([
            'organization_id' => $organization->id,
            'name' => 'Programs',
            'code' => 'PRG',
        ]);
        $employee = Employee::create([
            'organization_id' => $organization->id,
            'department_id' => $department->id,
            'employee_code' => 'EMP-LVE-001',
            'full_name' => 'Leave List Employee',
            'email' => 'leave.list@example.test',
            'employment_status' => 'Active',
        ]);
        $leaveType = LeaveType::create([
            'organization_id' => $organization->id,
            'name' => 'Annual Leave',
            'default_days' => 21,
        ]);
        LeaveBalance::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => 23,
            'used_days' => 0,
        ]);
        LeaveRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-06-09',
            'end_date' => '2026-06-10',
            'days_requested' => 2,
            'reason' => 'Family appointment',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('hrm.leave-requests.index', [
                'date_from' => '2026-01-01',
                'date_to' => '2026-12-31',
                'status' => 'Submitted',
                'leave_type_id' => $leaveType->id,
                'employee_name' => 'Leave List',
                'department_id' => $department->id,
            ]))
            ->assertOk()
            ->assertSee('Leave List')
            ->assertSee('(1) Records Found')
            ->assertSee('Leave List Employee')
            ->assertSee('Annual Leave')
            ->assertSee('23.00')
            ->assertSee('Family appointment')
            ->assertSee('Approve')
            ->assertSee('Reject');
    }

    public function test_employee_leave_page_shows_my_leave_and_allows_cancel_pending_request(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-LVE-002', 'Robinson Juma');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);
        $leaveType = LeaveType::create([
            'organization_id' => $organization->id,
            'name' => 'Annual Leave',
            'default_days' => 21,
        ]);
        LeaveBalance::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => 23,
            'used_days' => 0,
        ]);
        $otherEmployee = $this->employee($organization->id, 'EMP-LVE-003', 'Other Leave Employee');
        LeaveBalance::create([
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2026,
            'allocated_days' => 99,
            'used_days' => 0,
        ]);
        $leaveRequest = LeaveRequest::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-06-09',
            'end_date' => '2026-06-10',
            'days_requested' => 2,
            'reason' => 'I would like to kindly request a one-day leave',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($user)
            ->get(route('hrm.leave-requests.index', [
                'date_from' => '2026-01-01',
                'date_to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('My Leave List')
            ->assertSee('Apply for Leave')
            ->assertSee('Requesting As')
            ->assertSee('23.0')
            ->assertSee('Pending Approval')
            ->assertSee('Scheduled')
            ->assertSee('Taken')
            ->assertSee('Robinson Juma')
            ->assertSee('Cancel')
            ->assertDontSee('Select employee')
            ->assertDontSee('99.0')
            ->assertDontSee('Assign Leave')
            ->assertDontSee('Configure');

        $this
            ->actingAs($user)
            ->post(route('hrm.leave-requests.cancel', $leaveRequest))
            ->assertRedirect(route('hrm.leave-requests.index'));

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'Cancelled',
        ]);

        $this
            ->actingAs($user)
            ->get(route('hrm.leave-requests.index', [
                'date_from' => '2026-01-01',
                'date_to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('Cancelled');
    }

    public function test_employee_can_submit_timesheet_from_self_service(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-TMS-006', 'Self Service Timesheet Employee');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);

        $this
            ->actingAs($user)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('Submit Timesheet');

        $this
            ->actingAs($user)
            ->from(route('self-service.index'))
            ->post(route('self-service.timesheets.store'), [
                'week_start' => '2026-06-08',
                'entries' => [
                    [
                        'project' => '',
                        'activity' => 'Community visit',
                        'hours' => [0 => 5],
                    ],
                ],
            ])
            ->assertRedirect(route('self-service.index'))
            ->assertSessionHasErrors('entries');

        $this
            ->actingAs($user)
            ->post(route('self-service.timesheets.store'), [
                'week_start' => '2026-06-08',
                'entries' => [
                    [
                        'project' => 'Community Outreach Project',
                        'activity' => 'Community visit',
                        'hours' => [0 => 5, 1 => 4],
                    ],
                    [
                        'project' => 'Community Outreach Project',
                        'activity' => 'Reporting',
                        'hours' => [4 => 2],
                    ],
                ],
            ])
            ->assertRedirect(route('self-service.index'));

        $this->assertDatabaseHas('timesheets', [
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'period_start' => '2026-06-08',
            'period_end' => '2026-06-14',
            'status' => 'Submitted',
        ]);
        $this->assertDatabaseHas('timesheet_entries', [
            'project' => 'Community Outreach Project',
            'activity' => 'Community visit',
            'hours_worked' => 5,
        ]);
        $this->assertDatabaseHas('timesheet_entries', [
            'project' => 'Community Outreach Project',
            'activity' => 'Reporting',
            'hours_worked' => 2,
        ]);
    }

    public function test_employee_can_upload_evidence_for_own_paid_advance_only(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($firstOrganization->id, 'EMP-ADV-008', 'Evidence Employee');
        $user = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'Employee',
            'email' => $employee->email,
        ]);
        $ownAdvance = AdvanceRequest::create([
            'organization_id' => $firstOrganization->id,
            'employee_id' => $employee->id,
            'request_number' => 'ADV-2026-0300',
            'purpose' => 'Own paid advance',
            'amount_requested' => 200000,
            'amount_approved' => 200000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Paid',
        ]);
        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-ADV-009', 'Other Evidence Employee');
        $otherAdvance = AdvanceRequest::create([
            'organization_id' => $secondOrganization->id,
            'employee_id' => $otherEmployee->id,
            'request_number' => 'ADV-2026-0301',
            'purpose' => 'Other paid advance',
            'amount_requested' => 200000,
            'amount_approved' => 200000,
            'amount_retired' => 0,
            'currency' => 'TZS',
            'requested_date' => '2026-06-13',
            'status' => 'Paid',
        ]);

        $this
            ->actingAs($user)
            ->post(route('self-service.advances.documents.store', $ownAdvance), [
                'document_type' => 'Receipt',
                'title' => 'Self Receipts',
                'document_file' => UploadedFile::fake()->create('self-receipts.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('self-service.index'));

        $document = AdvanceRequestDocument::where('advance_request_id', $ownAdvance->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);

        $this
            ->actingAs($user)
            ->get(route('self-service.advances.documents.download', $document))
            ->assertOk();

        $this
            ->actingAs($user)
            ->post(route('self-service.advances.documents.store', $otherAdvance), [
                'document_type' => 'Receipt',
                'title' => 'Wrong Receipts',
                'document_file' => UploadedFile::fake()->create('wrong-receipts.pdf', 100, 'application/pdf'),
            ])
            ->assertNotFound();

        Storage::disk('public')->put('advance-documents/other/wrong-receipts.pdf', 'wrong receipts');
        $otherDocument = AdvanceRequestDocument::create([
            'organization_id' => $secondOrganization->id,
            'advance_request_id' => $otherAdvance->id,
            'document_type' => 'Receipt',
            'title' => 'Other Receipts',
            'file_path' => 'advance-documents/other/wrong-receipts.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'uploaded_by' => null,
        ]);

        $this
            ->actingAs($user)
            ->get(route('self-service.advances.documents.download', $otherDocument))
            ->assertNotFound();
    }

    public function test_super_admin_can_update_organization_status(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);

        $this
            ->actingAs($superAdmin)
            ->put(route('admin.organizations.status.update', $organization), [
                'subscription_status' => 'Suspended',
                'billing_status' => 'Blocked',
            ])
            ->assertRedirect(route('admin.organizations.index'));

        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
            'subscription_status' => 'Suspended',
            'billing_status' => 'Blocked',
        ]);
    }

    public function test_super_admin_can_update_organization_module_subscriptions(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);

        $payroll = PlatformModule::where('code', 'payroll')->firstOrFail();

        $this
            ->actingAs($superAdmin)
            ->put(route('admin.organizations.modules.update', $organization), [
                'modules' => [
                    $payroll->id => [
                        'status' => 'Inactive',
                        'activated_at' => now()->toDateString(),
                        'expires_at' => null,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.organizations.index'));

        $this->assertDatabaseHas('organization_modules', [
            'organization_id' => $organization->id,
            'platform_module_id' => $payroll->id,
            'status' => 'Inactive',
        ]);
    }

    public function test_tenant_user_cannot_access_inactive_subscription_module(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $payroll = PlatformModule::where('code', 'payroll')->firstOrFail();
        $organization->modules()->updateExistingPivot($payroll->id, ['status' => 'Inactive']);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('payroll.runs.index'))
            ->assertForbidden();
    }

    public function test_ngo_admin_can_view_read_only_subscription_and_modules(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('organization.subscription.show'))
            ->assertOk()
            ->assertSee($organization->plan)
            ->assertSee('HR Management Module')
            ->assertSee('Payroll Module')
            ->assertSee('Platform Super Admin');
    }

    public function test_dashboard_hides_inactive_module_shortcuts_for_tenant_admin(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $payroll = PlatformModule::where('code', 'payroll')->firstOrFail();
        $organization->modules()->updateExistingPivot($payroll->id, ['status' => 'Inactive']);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Subscription & Modules')
            ->assertDontSee('Payroll Runs')
            ->assertDontSee('Salary Setup');
    }

    public function test_dashboard_quick_links_are_scoped_for_ngo_admin(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Users & Roles', false)
            ->assertSee('Subscription & Modules', false)
            ->assertSee('Employees')
            ->assertSee('Payroll Runs')
            ->assertDontSee('My Self-Service')
            ->assertDontSee('Organizations')
            ->assertDontSee('Platform Users');
    }

    public function test_dashboard_quick_links_are_scoped_for_finance_manager(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Payroll Runs')
            ->assertSee('Payslips')
            ->assertSee('Advance &amp; Retirement', false)
            ->assertSee('Reports')
            ->assertDontSee('My Self-Service');

        foreach ([
            'hrm.employees.index',
            'hrm.attendance.index',
            'hrm.leave-requests.index',
            'admin.users.index',
        ] as $route) {
            $this
                ->actingAs($financeUser)
                ->get(route($route))
                ->assertForbidden();
        }
    }

    public function test_super_admin_can_lock_unlock_and_force_password_reset(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);
        $target = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);

        $this->actingAs($superAdmin)->post(route('admin.platform.users.lock', $target))->assertRedirect(route('admin.platform.security'));
        $this->assertNotNull($target->fresh()->locked_at);

        $this->actingAs($superAdmin)->post(route('admin.platform.users.force-password-reset', $target))->assertRedirect(route('admin.platform.security'));
        $this->assertTrue($target->fresh()->force_password_reset);

        $this->actingAs($superAdmin)->post(route('admin.platform.users.unlock', $target))->assertRedirect(route('admin.platform.security'));
        $this->assertNull($target->fresh()->locked_at);
    }

    public function test_super_admin_can_create_and_update_platform_users(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);

        $this
            ->actingAs($superAdmin)
            ->post(route('admin.platform.users.store'), [
                'organization_id' => $organization->id,
                'name' => 'Tenant Admin',
                'email' => 'tenant.admin@example.test',
                'role' => 'NGO Admin',
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.platform.users'));

        $user = User::where('email', 'tenant.admin@example.test')->firstOrFail();

        $this->assertSame('NGO Admin', $user->role);
        $this->assertSame($organization->id, $user->organization_id);

        $this
            ->actingAs($superAdmin)
            ->put(route('admin.platform.users.update', $user), [
                'organization_id' => $organization->id,
                'name' => 'Tenant Admin Updated',
                'email' => 'tenant.admin@example.test',
                'role' => 'NGO Admin',
                'password' => '',
            ])
            ->assertRedirect(route('admin.platform.users', ['organization_id' => $organization->id]));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Tenant Admin Updated',
            'role' => 'NGO Admin',
        ]);
    }

    public function test_super_admin_can_manage_ngo_admins_from_organization_register(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);

        $employee = User::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Hidden Register Employee',
            'role' => 'Employee',
        ]);

        $this
            ->actingAs($superAdmin)
            ->post(route('admin.organizations.admins.store', $organization), [
                'name' => 'Organization Admin',
                'email' => 'org.admin@example.test',
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.organizations.index'));

        $ngoAdmin = User::where('email', 'org.admin@example.test')->firstOrFail();

        $this->assertSame('NGO Admin', $ngoAdmin->role);
        $this->assertSame($organization->id, $ngoAdmin->organization_id);
        $this->assertTrue(Hash::check('password123', $ngoAdmin->password));

        $this
            ->actingAs($superAdmin)
            ->get(route('admin.organizations.index'))
            ->assertOk()
            ->assertSee('Organization Admin')
            ->assertSee((string) $organization->users()->count())
            ->assertDontSee('Hidden Register Employee');

        $this
            ->actingAs($superAdmin)
            ->put(route('admin.organizations.admins.update', [$organization, $ngoAdmin]), [
                'name' => 'Organization Admin Updated',
                'email' => 'org.admin@example.test',
                'password' => 'newpassword123',
            ])
            ->assertRedirect(route('admin.organizations.index'));

        $ngoAdmin->refresh();

        $this->assertSame('Organization Admin Updated', $ngoAdmin->name);
        $this->assertSame('NGO Admin', $ngoAdmin->role);
        $this->assertTrue(Hash::check('newpassword123', $ngoAdmin->password));

        $this
            ->actingAs($superAdmin)
            ->put(route('admin.organizations.admins.update', [$organization, $employee]), [
                'name' => 'Employee Promoted By Mistake',
                'email' => $employee->email,
                'password' => '',
            ])
            ->assertNotFound();
    }

    public function test_platform_users_page_hides_tenant_staff_but_organization_register_shows_counts(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Visible NGO Admin',
            'role' => 'NGO Admin',
        ]);

        $employee = User::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Hidden Tenant Employee',
            'role' => 'Employee',
        ]);

        User::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Hidden Finance Manager',
            'role' => 'Finance Manager',
        ]);

        $this
            ->actingAs($superAdmin)
            ->get(route('admin.platform.users', ['organization_id' => $organization->id]))
            ->assertOk()
            ->assertSee($ngoAdmin->name)
            ->assertDontSee('Hidden Tenant Employee')
            ->assertDontSee('Hidden Finance Manager');

        $this
            ->actingAs($superAdmin)
            ->get(route('admin.organizations.index'))
            ->assertOk()
            ->assertSee($organization->name)
            ->assertSee((string) $organization->users()->count())
            ->assertDontSee('Hidden Tenant Employee')
            ->assertDontSee('Hidden Finance Manager');

        $this
            ->actingAs($superAdmin)
            ->put(route('admin.platform.users.update', $employee), [
                'organization_id' => $organization->id,
                'name' => 'Promoted From Platform',
                'email' => $employee->email,
                'role' => 'NGO Admin',
                'password' => '',
            ])
            ->assertNotFound();
    }

    public function test_super_admin_can_save_plan_update_ticket_and_trigger_backup(): void
    {
        Storage::fake('local');

        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
        ]);
        $ticket = SupportTicket::create([
            'organization_id' => $organization->id,
            'ticket_number' => 'SUP-TST-001',
            'subject' => 'Test support ticket',
            'priority' => 'Normal',
            'status' => 'Open',
        ]);

        $this
            ->actingAs($superAdmin)
            ->post(route('admin.platform.plans.store'), [
                'name' => 'Donor Plus',
                'code' => 'donor-plus',
                'monthly_price' => 199,
                'max_users' => 50,
                'storage_gb' => 100,
                'features' => "Payroll\nReports",
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.platform.subscriptions'));

        $this->assertDatabaseHas('subscription_plans', [
            'code' => 'donor-plus',
            'name' => 'Donor Plus',
        ]);
        $this->assertTrue(SubscriptionPlan::where('code', 'donor-plus')->first()->is_active);

        $this
            ->actingAs($superAdmin)
            ->put(route('admin.platform.tickets.update', $ticket), [
                'status' => 'Resolved',
                'assigned_to' => 'Support Lead',
            ])
            ->assertRedirect(route('admin.platform.system'));

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'status' => 'Resolved',
            'assigned_to' => 'Support Lead',
        ]);

        $this
            ->actingAs($superAdmin)
            ->post(route('admin.platform.backups.store'), [
                'notes' => 'Before release',
            ])
            ->assertRedirect(route('admin.platform.system'));

        $this->assertDatabaseHas('backup_runs', [
            'backup_type' => 'Manual',
            'status' => 'Completed',
            'notes' => 'Before release',
        ]);
    }

    public function test_blocked_tenant_cannot_access_application_modules(): void
    {
        $organization = Organization::create([
            'name' => 'Blocked NGO',
            'slug' => 'blocked-ngo',
            'plan' => 'Basic',
            'subscription_status' => 'Suspended',
            'billing_status' => 'Blocked',
        ]);

        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_ngo_admin_cannot_view_or_edit_employee_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $ownEmployee = $this->employee($firstOrganization->id, 'EMP-001', 'Asha Mollel');
        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-002', 'Grace Otieno');

        $this
            ->actingAs($ngoAdmin)
            ->get(route('hrm.employees.index'))
            ->assertOk()
            ->assertSee($ownEmployee->full_name)
            ->assertDontSee($otherEmployee->full_name);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('hrm.employees.edit', $otherEmployee))
            ->assertNotFound();

        $this
            ->actingAs($ngoAdmin)
            ->put(route('hrm.employees.update', $otherEmployee), [
                'employee_code' => $otherEmployee->employee_code,
                'full_name' => 'Changed Name',
                'employment_status' => 'Active',
            ])
            ->assertNotFound();
    }

    public function test_employee_supervisor_must_belong_to_the_same_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $otherSupervisor = $this->employee($secondOrganization->id, 'EMP-900', 'Other Supervisor');

        $this
            ->actingAs($ngoAdmin)
            ->from(route('hrm.employees.index'))
            ->post(route('hrm.employees.store'), [
                'supervisor_id' => $otherSupervisor->id,
                'employee_code' => 'EMP-003',
                'full_name' => 'New Employee',
                'employment_status' => 'Active',
            ])
            ->assertRedirect(route('hrm.employees.index'))
            ->assertSessionHasErrors('supervisor_id');

        $this->assertDatabaseMissing('employees', [
            'organization_id' => $firstOrganization->id,
            'employee_code' => 'EMP-003',
        ]);
    }

    public function test_ngo_admin_cannot_approve_leave_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-004', 'Other Leave Employee');
        $otherLeaveType = LeaveType::create([
            'organization_id' => $secondOrganization->id,
            'name' => 'Annual Leave',
            'default_days' => 21,
        ]);
        $otherLeave = LeaveRequest::create([
            'organization_id' => $secondOrganization->id,
            'employee_id' => $otherEmployee->id,
            'leave_type_id' => $otherLeaveType->id,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-16',
            'days_requested' => 2,
            'status' => 'Supervisor Approved',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->post(route('hrm.leave-requests.approve', $otherLeave))
            ->assertNotFound();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $otherLeave->id,
            'status' => 'Supervisor Approved',
            'approved_at' => null,
        ]);
    }

    public function test_attendance_cannot_be_saved_for_employee_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-005', 'Other Attendance Employee');

        $this
            ->actingAs($ngoAdmin)
            ->from(route('hrm.attendance.index'))
            ->post(route('hrm.attendance.store'), [
                'attendance_date' => '2026-06-15',
                'records' => [
                    [
                        'employee_id' => $otherEmployee->id,
                        'status' => 'Present',
                        'clock_in' => '08:00',
                        'clock_out' => '17:00',
                    ],
                ],
            ])
            ->assertRedirect(route('hrm.attendance.index'))
            ->assertSessionHasErrors('records.0.employee_id');

        $this->assertDatabaseMissing('attendance_records', [
            'organization_id' => $firstOrganization->id,
            'employee_id' => $otherEmployee->id,
        ]);
    }

    public function test_ngo_admin_cannot_approve_timesheet_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-006', 'Other Timesheet Employee');
        $otherTimesheet = Timesheet::create([
            'organization_id' => $secondOrganization->id,
            'employee_id' => $otherEmployee->id,
            'period_start' => '2026-06-08',
            'period_end' => '2026-06-14',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->post(route('hrm.timesheets.approve', $otherTimesheet))
            ->assertNotFound();

        $this->assertDatabaseHas('timesheets', [
            'id' => $otherTimesheet->id,
            'status' => 'Submitted',
            'approved_at' => null,
        ]);
    }

    public function test_timesheets_require_project_and_activity_for_charged_hours(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $hrUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'HR Admin',
        ]);
        $employee = $this->employee($organization->id, 'EMP-TMS-001', 'Timesheet Employee');

        $payload = [
            'employee_id' => $employee->id,
            'week_start' => '2026-06-08',
            'status' => 'Submitted',
            'entries' => [
                [
                    'project' => '',
                    'activity' => 'Household registration',
                    'hours' => [0 => 4],
                ],
            ],
        ];

        $this
            ->actingAs($hrUser)
            ->from(route('hrm.timesheets.index'))
            ->post(route('hrm.timesheets.store'), $payload)
            ->assertRedirect(route('hrm.timesheets.index'))
            ->assertSessionHasErrors('entries');

        $payload['entries'] = [
            [
                'project' => 'Community Outreach Project',
                'activity' => 'Household registration',
                'hours' => [0 => 4, 1 => 3],
            ],
            [
                'project' => 'Girls Education Project',
                'activity' => 'Donor reporting',
                'hours' => [0 => 2],
            ],
        ];

        $this
            ->actingAs($hrUser)
            ->post(route('hrm.timesheets.store'), $payload)
            ->assertRedirect(route('hrm.timesheets.index', [
                'employee_id' => $employee->id,
                'week_start' => '2026-06-08',
            ]));

        $this->assertDatabaseHas('timesheet_entries', [
            'project' => 'Community Outreach Project',
            'activity' => 'Household registration',
            'hours_worked' => 4,
        ]);
        $this->assertDatabaseHas('timesheet_entries', [
            'project' => 'Girls Education Project',
            'activity' => 'Donor reporting',
            'hours_worked' => 2,
        ]);
        $this->assertSame(0, PayrollItem::query()->count());

        $this
            ->actingAs($hrUser)
            ->get(route('hrm.timesheets.index'))
            ->assertOk()
            ->assertSee('Hours Charged By Project')
            ->assertSee('Community Outreach Project')
            ->assertSee('Girls Education Project')
            ->assertSee('Charged Effort Records')
            ->assertSee('Hours Charged By Activity')
            ->assertSee('Donor reporting');

        $export = $this
            ->actingAs($hrUser)
            ->get(route('hrm.timesheets.export', [
                'date_from' => '2026-06-08',
                'date_to' => '2026-06-14',
                'project' => 'Community Outreach Project',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $export->streamedContent();

        $this->assertStringContainsString('Project Charged', $csv);
        $this->assertStringContainsString('Community Outreach Project', $csv);
        $this->assertStringContainsString('Household registration', $csv);
        $this->assertStringNotContainsString('Girls Education Project', $csv);
    }

    public function test_employee_can_submit_only_own_timesheet_without_manager_report_access(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $employee = $this->employee($organization->id, 'EMP-TMS-002', 'Employee Timesheet Owner');
        $otherEmployee = $this->employee($organization->id, 'EMP-TMS-003', 'Other Timesheet Owner');
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'email' => $employee->email,
            'role' => 'Employee',
        ]);

        $this
            ->actingAs($user)
            ->get(route('hrm.timesheets.index'))
            ->assertOk()
            ->assertSee('Open Weekly Timesheet')
            ->assertDontSee('Timesheet Effort Report');

        $this
            ->actingAs($user)
            ->from(route('hrm.timesheets.index'))
            ->post(route('hrm.timesheets.store'), [
                'employee_id' => $otherEmployee->id,
                'week_start' => '2026-06-08',
                'status' => 'Submitted',
                'entries' => [
                    [
                        'project' => 'Nutrition Grant',
                        'activity' => 'Field visit',
                        'hours' => [0 => 6],
                    ],
                ],
            ])
            ->assertRedirect(route('hrm.timesheets.index'))
            ->assertSessionHasErrors('employee_id');

        $this
            ->actingAs($user)
            ->post(route('hrm.timesheets.store'), [
                'employee_id' => $employee->id,
                'week_start' => '2026-06-08',
                'status' => 'Submitted',
                'entries' => [
                    [
                        'project' => 'Nutrition Grant',
                        'activity' => 'Field visit',
                        'hours' => [0 => 6],
                    ],
                ],
            ])
            ->assertRedirect(route('hrm.timesheets.index', [
                'employee_id' => $employee->id,
                'week_start' => '2026-06-08',
            ]));

        $this->assertDatabaseHas('timesheets', [
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'status' => 'Submitted',
        ]);
        $this->assertDatabaseMissing('timesheets', [
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
        ]);
    }

    public function test_supervisor_can_approve_only_direct_report_timesheets(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $supervisorEmployee = $this->employee($organization->id, 'EMP-SUP-001', 'Timesheet Supervisor');
        $directReport = Employee::create([
            'organization_id' => $organization->id,
            'supervisor_id' => $supervisorEmployee->id,
            'employee_code' => 'EMP-TMS-004',
            'full_name' => 'Direct Report',
            'email' => 'direct.report@example.test',
            'employment_status' => 'Active',
        ]);
        $otherEmployee = $this->employee($organization->id, 'EMP-TMS-005', 'Unrelated Report');
        $supervisorUser = User::factory()->create([
            'organization_id' => $organization->id,
            'email' => $supervisorEmployee->email,
            'role' => 'Supervisor',
        ]);

        $directTimesheet = Timesheet::create([
            'organization_id' => $organization->id,
            'employee_id' => $directReport->id,
            'period_start' => '2026-06-08',
            'period_end' => '2026-06-14',
            'status' => 'Submitted',
        ]);
        $rejectedTimesheet = Timesheet::create([
            'organization_id' => $organization->id,
            'employee_id' => $directReport->id,
            'period_start' => '2026-06-15',
            'period_end' => '2026-06-21',
            'status' => 'Submitted',
        ]);
        $otherTimesheet = Timesheet::create([
            'organization_id' => $organization->id,
            'employee_id' => $otherEmployee->id,
            'period_start' => '2026-06-08',
            'period_end' => '2026-06-14',
            'status' => 'Submitted',
        ]);

        $this
            ->actingAs($supervisorUser)
            ->post(route('hrm.timesheets.approve', $otherTimesheet))
            ->assertForbidden();

        $this
            ->actingAs($supervisorUser)
            ->post(route('hrm.timesheets.approve', $directTimesheet))
            ->assertRedirect(route('hrm.timesheets.index'));

        $this->assertSame('Approved', $directTimesheet->fresh()->status);
        $this->assertSame('Submitted', $otherTimesheet->fresh()->status);

        $this
            ->actingAs($supervisorUser)
            ->post(route('hrm.timesheets.reject', $rejectedTimesheet), [
                'review_comment' => 'Please correct Friday project allocation.',
            ])
            ->assertRedirect(route('hrm.timesheets.index'));

        $this->assertDatabaseHas('timesheets', [
            'id' => $rejectedTimesheet->id,
            'status' => 'Rejected',
            'review_comment' => 'Please correct Friday project allocation.',
        ]);

        $employeeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'email' => $directReport->email,
            'role' => 'Employee',
        ]);

        $this
            ->actingAs($employeeUser)
            ->get(route('self-service.index'))
            ->assertOk()
            ->assertSee('Please correct Friday project allocation.');
    }

    public function test_ngo_admin_cannot_download_document_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-007', 'Other Document Employee');
        $otherDocument = EmployeeDocument::create([
            'organization_id' => $secondOrganization->id,
            'employee_id' => $otherEmployee->id,
            'document_type' => 'ID / Passport',
            'title' => 'Other Passport',
            'file_path' => 'employee-documents/other-passport.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'uploaded_by' => $ngoAdmin->id,
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('hrm.documents.download', $otherDocument))
            ->assertNotFound();
    }

    public function test_ngo_admin_cannot_update_contract_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $ownEmployee = $this->employee($firstOrganization->id, 'EMP-108', 'Own Contract Employee');
        $otherEmployee = $this->employee($secondOrganization->id, 'EMP-008', 'Other Contract Employee');
        $otherContract = Contract::create([
            'organization_id' => $secondOrganization->id,
            'employee_id' => $otherEmployee->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'Active',
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->put(route('hrm.contracts.update', $otherContract), [
                'employee_id' => $ownEmployee->id,
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'status' => 'Terminated',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('contracts', [
            'id' => $otherContract->id,
            'status' => 'Active',
        ]);
    }

    public function test_ngo_admin_cannot_approve_payroll_run_from_another_organization(): void
    {
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $otherPeriod = PayrollPeriod::create([
            'organization_id' => $secondOrganization->id,
            'name' => 'June 2026',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => 'Open',
        ]);
        $otherRun = PayrollRun::create([
            'organization_id' => $secondOrganization->id,
            'payroll_period_id' => $otherPeriod->id,
            'status' => 'Reviewed',
            'gross_total' => 1000,
            'deduction_total' => 100,
            'net_total' => 900,
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->post(route('payroll.runs.approve', $otherRun))
            ->assertNotFound();

        $this->assertDatabaseHas('payroll_runs', [
            'id' => $otherRun->id,
            'status' => 'Reviewed',
        ]);
    }

    public function test_payroll_run_must_be_reviewed_before_approval_and_payment(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $employee = $this->employee($organization->id, 'EMP-PAY-001', 'Payroll Employee');
        $period = PayrollPeriod::create([
            'organization_id' => $organization->id,
            'name' => 'June 2026',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => 'Open',
        ]);
        $run = PayrollRun::create([
            'organization_id' => $organization->id,
            'payroll_period_id' => $period->id,
            'status' => 'Draft',
            'gross_total' => 1200,
            'deduction_total' => 200,
            'net_total' => 1000,
        ]);
        PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1000,
            'total_allowances' => 200,
            'total_deductions' => 200,
            'gross_salary' => 1200,
            'net_salary' => 1000,
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('payroll.runs.approve', $run), [
                'comments' => 'Trying to skip review.',
            ])
            ->assertStatus(422);

        $this
            ->actingAs($financeUser)
            ->post(route('payroll.runs.review', $run), [
                'comments' => 'Totals checked.',
            ])
            ->assertRedirect(route('payroll.runs.index', ['run_id' => $run->id]));

        $this->assertSame('Reviewed', $run->fresh()->status);
        $this->assertDatabaseHas('payroll_approvals', [
            'payroll_run_id' => $run->id,
            'status' => 'Reviewed',
            'comments' => 'Totals checked.',
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('payroll.runs.approve', $run->fresh()), [
                'comments' => 'Approved for payment.',
            ])
            ->assertRedirect(route('payroll.runs.index', ['run_id' => $run->id]));

        $this->assertSame('Approved', $run->fresh()->status);
        $this->assertDatabaseHas('payroll_approvals', [
            'payroll_run_id' => $run->id,
            'status' => 'Approved',
            'comments' => 'Approved for payment.',
        ]);

        $this
            ->actingAs($financeUser)
            ->post(route('payroll.runs.mark-paid', $run->fresh()), [
                'comments' => 'Bank batch paid.',
            ])
            ->assertRedirect(route('payroll.runs.index', ['run_id' => $run->id]));

        $this->assertSame('Paid', $run->fresh()->status);
        $this->assertSame(2, PayrollApproval::where('payroll_run_id', $run->id)->count());
    }

    public function test_payslip_shows_allowance_deduction_and_employer_contribution_breakdown(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $employee = $this->employee($organization->id, 'EMP-PAY-002', 'Payslip Employee');
        $period = PayrollPeriod::create([
            'organization_id' => $organization->id,
            'name' => 'June 2026',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => 'Open',
        ]);
        $run = PayrollRun::create([
            'organization_id' => $organization->id,
            'payroll_period_id' => $period->id,
            'status' => 'Approved',
            'gross_total' => 1250,
            'deduction_total' => 180,
            'net_total' => 1070,
        ]);
        $item = PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1000,
            'total_allowances' => 250,
            'total_deductions' => 180,
            'total_employer_contributions' => 100,
            'gross_salary' => 1250,
            'net_salary' => 1070,
        ]);

        PayrollAllowance::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'name' => 'Transport Allowance',
            'type' => 'Transport',
            'amount' => 150,
            'is_recurring' => true,
        ]);
        PayrollDeduction::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'name' => 'PAYE',
            'type' => 'PAYE',
            'amount' => 80,
            'is_recurring' => true,
        ]);
        $payslip = Payslip::create([
            'organization_id' => $organization->id,
            'payroll_item_id' => $item->id,
            'employee_id' => $employee->id,
            'payslip_number' => 'PS-202606-000001',
            'generated_at' => now(),
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('payroll.payslips.show', $payslip))
            ->assertOk()
            ->assertSee('Transport Allowance')
            ->assertSee('PAYE')
            ->assertSee('Other Allowances')
            ->assertSee('Total Deductions')
            ->assertSee('PAYROLL SLIP')
            ->assertSee('1,070.00');
    }

    public function test_ngo_admin_can_manage_only_own_organization_branding_files(): void
    {
        Storage::fake('local');
        [$firstOrganization, $secondOrganization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $ngoAdmin = User::factory()->create([
            'organization_id' => $firstOrganization->id,
            'role' => 'NGO Admin',
        ]);

        $this->withoutMiddleware([
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        ]);

        $this
            ->actingAs($ngoAdmin)
            ->post(route('organization.branding.update'), [
                '_method' => 'PUT',
                'name' => 'First NGO Branded',
                'address' => 'Plot 10, Dar es Salaam',
                'phone' => '+255 700 000 000',
                'contact_email' => 'info@first.test',
                'website' => 'https://first.test',
                'primary_color' => '#123456',
                'secondary_color' => '#abcdef',
                'document_footer_text' => 'Official First NGO document.',
                'logo' => UploadedFile::fake()->image('logo.png', 120, 80),
                'document_header_logo' => UploadedFile::fake()->image('header.png', 200, 80),
                'footer_logo' => UploadedFile::fake()->image('footer.png', 120, 40),
                'stamp_signature' => UploadedFile::fake()->image('stamp.png', 100, 100),
            ])
            ->assertRedirect(route('organization.branding.show'));

        $firstOrganization->refresh();

        $this->assertSame('First NGO Branded', $firstOrganization->name);
        $this->assertStringStartsWith('tenant-branding/'.$firstOrganization->id.'/', $firstOrganization->logo_path);
        $this->assertStringStartsWith('tenant-branding/'.$firstOrganization->id.'/', $firstOrganization->document_header_logo_path);
        $this->assertStringStartsWith('tenant-branding/'.$firstOrganization->id.'/', $firstOrganization->footer_logo_path);
        $this->assertStringStartsWith('tenant-branding/'.$firstOrganization->id.'/', $firstOrganization->stamp_signature_path);
        Storage::disk('local')->assertExists($firstOrganization->logo_path);
        $this->assertNull($secondOrganization->fresh()->logo_path);

        $this
            ->actingAs($ngoAdmin)
            ->get(route('organization.branding.show', ['organization_id' => $secondOrganization->id]))
            ->assertForbidden();
    }

    public function test_payslip_pdf_uses_tenant_branding_instead_of_platform_branding(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $organization->update([
            'name' => 'Tenant Branded NGO',
            'address' => 'Program House',
            'contact_email' => 'payroll@tenant.test',
            'document_footer_text' => 'Tenant official payroll document.',
        ]);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $employee = $this->employee($organization->id, 'EMP-BRAND-001', 'Brand Payslip Employee');
        $period = PayrollPeriod::create([
            'organization_id' => $organization->id,
            'name' => 'June 2026',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => 'Open',
        ]);
        $run = PayrollRun::create([
            'organization_id' => $organization->id,
            'payroll_period_id' => $period->id,
            'status' => 'Approved',
            'gross_total' => 1000,
            'deduction_total' => 100,
            'net_total' => 900,
        ]);
        $item = PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1000,
            'total_allowances' => 0,
            'total_deductions' => 100,
            'total_employer_contributions' => 0,
            'gross_salary' => 1000,
            'net_salary' => 900,
        ]);
        $payslip = Payslip::create([
            'organization_id' => $organization->id,
            'payroll_item_id' => $item->id,
            'employee_id' => $employee->id,
            'payslip_number' => 'PS-BRAND-001',
            'generated_at' => now(),
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('payroll.payslips.show', $payslip))
            ->assertOk()
            ->assertSee('Tenant Branded NGO')
            ->assertSee('Tenant official payroll document.')
            ->assertSee('PAYROLL SLIP')
            ->assertDontSee('SarielERP - Employee Payslip');

        $response = $this
            ->actingAs($financeUser)
            ->get(route('payroll.payslips.download', $payslip))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_reports_show_payroll_cost_by_department_and_liabilities(): void
    {
        [$organization] = $this->organizations();
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
        ]);
        $department = Department::create([
            'organization_id' => $organization->id,
            'name' => 'Programs',
            'code' => 'PRG',
        ]);
        $employee = Employee::create([
            'organization_id' => $organization->id,
            'department_id' => $department->id,
            'employee_code' => 'EMP-RPT-001',
            'full_name' => 'Report Employee',
            'employment_status' => 'Active',
        ]);
        $period = PayrollPeriod::create([
            'organization_id' => $organization->id,
            'name' => 'June 2026',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => 'Open',
        ]);
        $run = PayrollRun::create([
            'organization_id' => $organization->id,
            'payroll_period_id' => $period->id,
            'status' => 'Paid',
            'gross_total' => 1250,
            'deduction_total' => 180,
            'net_total' => 1070,
        ]);
        PayrollItem::create([
            'organization_id' => $organization->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1000,
            'total_allowances' => 250,
            'total_deductions' => 180,
            'total_employer_contributions' => 100,
            'gross_salary' => 1250,
            'net_salary' => 1070,
        ]);

        $this
            ->actingAs($financeUser)
            ->get(route('reports.index', [
                'date_from' => '2026-06-01',
                'date_to' => '2026-06-30',
            ]))
            ->assertOk()
            ->assertSee('Payroll Cost By Department')
            ->assertSee('Programs')
            ->assertSee('1,350.00')
            ->assertSee('Statutory &amp; Employer Liabilities', false)
            ->assertSee('280.00');
    }

    private function organizations(): array
    {
        $first = Organization::create([
            'name' => 'First NGO',
            'slug' => 'first-ngo',
            'plan' => 'Basic',
            'subscription_status' => 'Active',
            'billing_status' => 'Current',
        ]);

        $second = Organization::create([
            'name' => 'Second NGO',
            'slug' => 'second-ngo',
            'plan' => 'Standard',
            'subscription_status' => 'Active',
            'billing_status' => 'Current',
        ]);

        $this->seed(ModuleSubscriptionSeeder::class);

        return [$first, $second];
    }

    private function employee(int $organizationId, string $employeeCode, string $fullName): Employee
    {
        return Employee::create([
            'organization_id' => $organizationId,
            'employee_code' => $employeeCode,
            'full_name' => $fullName,
            'email' => strtolower(str_replace(' ', '.', $fullName)).'@example.test',
            'employment_status' => 'Active',
        ]);
    }
}
