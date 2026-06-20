<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\Department;
use App\Http\Requests\HRM\LeaveRequestRequest;
use App\Models\HRM\Employee;
use App\Models\HRM\HrAuditLog;
use App\Models\HRM\LeaveBalance;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\LeaveType;
use App\Services\HRM\LeaveApprovalGuardService;
use App\Services\HRM\LeaveAttendanceSyncService;
use App\Services\HRM\LeaveBalanceService;
use App\Services\HRM\LeaveWorkflowAuthorizer;
use App\Services\HRM\HrAuditLogger;
use App\Services\WorkflowEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveRequestPageController extends Controller
{
    use ResolvesOrganization;

    public function __construct(
        private readonly LeaveBalanceService $leaveBalances,
        private readonly LeaveAttendanceSyncService $leaveAttendanceSync,
        private readonly LeaveApprovalGuardService $leaveApprovalGuard,
        private readonly HrAuditLogger $auditLogger,
        private readonly LeaveWorkflowAuthorizer $leaveAuthorizer,
        private readonly WorkflowEmailService $workflowEmail
    ) {
    }

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $isEmployeeView = $request->user()?->role === 'Employee';
        $status = $request->string('status')->toString();
        $employeeId = $request->integer('employee_id');
        $employeeName = $request->string('employee_name')->toString();
        $departmentId = $request->integer('department_id');
        $leaveTypeId = $request->integer('leave_type_id');
        $includePastEmployees = $request->boolean('include_past_employees');
        $dateFrom = $request->date('date_from')?->toDateString() ?? now()->startOfYear()->toDateString();
        $dateTo = $request->date('date_to')?->toDateString() ?? now()->endOfYear()->toDateString();

        $employees = Employee::query()
            ->forOrganization($organizationId)
            ->when(! $includePastEmployees, fn ($query) => $query->whereIn('employment_status', ['Active', 'On Leave']))
            ->orderBy('full_name')
            ->get(['id', 'employee_code', 'full_name', 'email', 'supervisor_id']);

        $visibleEmployees = $this->leaveAuthorizer->visibleEmployees($employees, $request->user());
        $visibleEmployeeIds = $visibleEmployees->pluck('id')->all();
        $currentEmployee = $isEmployeeView ? $visibleEmployees->first() : null;

        $leaveTypes = LeaveType::query()
            ->where('organization_id', $organizationId)
            ->orderBy('name')
            ->get();

        $leaveRequests = LeaveRequest::query()
            ->forOrganization($organizationId)
            ->with(['employee.department', 'employee.position', 'leaveType', 'supervisor'])
            ->tap(fn ($query) => $this->leaveAuthorizer->applyVisibility($query, $request->user()))
            ->whereDate('start_date', '>=', $dateFrom)
            ->whereDate('end_date', '<=', $dateTo)
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($employeeId > 0, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($leaveTypeId > 0, fn ($query) => $query->where('leave_type_id', $leaveTypeId))
            ->when($employeeName !== '', fn ($query) => $query->whereHas('employee', fn ($employeeQuery) => $employeeQuery->where('full_name', 'like', "%{$employeeName}%")))
            ->when($departmentId > 0, fn ($query) => $query->whereHas('employee', fn ($employeeQuery) => $employeeQuery->where('department_id', $departmentId)))
            ->latest('start_date')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $auditTrail = HrAuditLog::query()
            ->where('organization_id', $organizationId)
            ->where('auditable_type', LeaveRequest::class)
            ->whereIn('auditable_id', $leaveRequests->getCollection()->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('auditable_id');

        $leaveActions = $leaveRequests->getCollection()
            ->mapWithKeys(fn (LeaveRequest $leaveRequest) => [
                $leaveRequest->id => [
                    'canSupervisorApprove' => $this->leaveAuthorizer->canSupervisorApprove($request->user(), $leaveRequest),
                    'canFinalApprove' => $this->leaveAuthorizer->canFinalApprove($request->user()),
                    'canReject' => $this->leaveAuthorizer->canReject($request->user(), $leaveRequest),
                    'canCancel' => $this->leaveAuthorizer->canCancel($request->user(), $leaveRequest),
                ],
            ]);

        return view('hrm.leave-requests.index', [
            'employees' => $visibleEmployees,
            'currentEmployee' => $currentEmployee,
            'leaveTypes' => $leaveTypes,
            'departments' => Department::query()
                ->where('organization_id', $organizationId)
                ->orderBy('name')
                ->get(['id', 'name']),
            'leaveRequests' => $leaveRequests,
            'auditTrail' => $auditTrail,
            'leaveBalances' => LeaveBalance::query()
                ->where('organization_id', $organizationId)
                ->when(! $this->leaveAuthorizer->canManageLeave($request->user()), fn ($query) => $query->whereIn('employee_id', $visibleEmployeeIds ?: [0]))
                ->with(['employee', 'leaveType'])
                ->where('year', now()->year)
                ->orderByDesc('year')
                ->latest()
                ->limit(12)
                ->get(),
            'balanceLookup' => LeaveBalance::query()
                ->where('organization_id', $organizationId)
                ->when(! $this->leaveAuthorizer->canManageLeave($request->user()), fn ($query) => $query->whereIn('employee_id', $visibleEmployeeIds ?: [0]))
                ->where('year', now()->year)
                ->get()
                ->keyBy(fn (LeaveBalance $balance) => $balance->employee_id.'-'.$balance->leave_type_id),
            'currentYear' => now()->year,
            'leaveActions' => $leaveActions,
            'statuses' => $this->statuses(),
            'selectedStatus' => $status,
            'selectedEmployeeId' => $employeeId,
            'selectedEmployeeName' => $employeeName,
            'selectedDepartmentId' => $departmentId,
            'selectedLeaveTypeId' => $leaveTypeId,
            'includePastEmployees' => $includePastEmployees,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'isEmployeeView' => $isEmployeeView,
            'employeeStatusChips' => ['Rejected', 'Cancelled', 'Pending Approval', 'Scheduled', 'Taken'],
            'summary' => $this->summary($organizationId, $request),
            'permissions' => [
                'role' => $this->leaveAuthorizer->role($request->user()),
                'canAllocateBalance' => $this->leaveAuthorizer->canAllocateBalance($request->user()),
                'canFinalApprove' => $this->leaveAuthorizer->canFinalApprove($request->user()),
                'canManageLeave' => $this->leaveAuthorizer->canManageLeave($request->user()),
            ],
        ]);
    }

    public function storeBalance(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_unless($this->leaveAuthorizer->canAllocateBalance($request->user()), 403);

        $validated = $request->validate([
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'leave_type_id' => [
                'required',
                Rule::exists('leave_types', 'id')->where('organization_id', $organizationId),
            ],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'allocated_days' => ['required', 'numeric', 'min:0'],
        ]);

        LeaveBalance::updateOrCreate(
            [
                'organization_id' => $organizationId,
                'employee_id' => (int) $validated['employee_id'],
                'leave_type_id' => (int) $validated['leave_type_id'],
                'year' => (int) $validated['year'],
            ],
            [
                'allocated_days' => $validated['allocated_days'],
            ]
        );

        return redirect()
            ->route('hrm.leave-requests.index')
            ->with('success', 'Leave balance saved successfully.');
    }

    public function store(LeaveRequestRequest $request): RedirectResponse
    {
        abort_unless($this->leaveAuthorizer->canRequestFor($request->user(), (int) $request->input('employee_id')), 403);

        DB::transaction(function () use ($request) {
            $leaveRequest = LeaveRequest::create($request->validated() + [
                'organization_id' => $this->organizationId($request),
                'approved_at' => $request->input('status') === 'Approved' ? now() : null,
            ]);

            $this->auditLogger->log($leaveRequest->organization_id, 'leave.request.created', $leaveRequest, [
                'status' => $leaveRequest->status,
                'days_requested' => (float) $leaveRequest->days_requested,
            ]);

            if (in_array($leaveRequest->status, ['Draft', 'Submitted'], true)) {
                DB::afterCommit(fn () => $this->workflowEmail->leaveSubmitted($leaveRequest));
            }
        });

        return redirect()
            ->route('hrm.leave-requests.index')
            ->with('success', 'Leave request created successfully.');
    }

    public function supervisorApprove(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($leaveRequest->organization_id === $this->organizationId($request), 404);
        abort_unless($this->leaveAuthorizer->canSupervisorApprove($request->user(), $leaveRequest), 403);

        $validated = $request->validate([
            'supervisor_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($leaveRequest, $validated) {
            if (in_array($leaveRequest->status, ['Draft', 'Submitted'], true)) {
                $leaveRequest->update([
                    'status' => 'Supervisor Approved',
                    'supervisor_reviewed_by' => auth()->id(),
                    'supervisor_reviewed_at' => now(),
                    'supervisor_comment' => $validated['supervisor_comment'] ?? null,
                    'rejection_reason' => null,
                ]);

                $this->auditLogger->log($leaveRequest->organization_id, 'leave.request.supervisor_approved', $leaveRequest, [
                    'comment' => $validated['supervisor_comment'] ?? null,
                ]);

                DB::afterCommit(function () use ($leaveRequest, $validated): void {
                    $this->workflowEmail->leaveStatusChanged($leaveRequest, 'Supervisor Approved', $validated['supervisor_comment'] ?? null);
                    $this->workflowEmail->leaveReadyForFinalApproval($leaveRequest);
                });
            }
        });

        return redirect()
            ->route('hrm.leave-requests.index')
            ->with('success', 'Leave request supervisor-approved.');
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($leaveRequest->organization_id === $this->organizationId($request), 404);
        abort_unless($this->leaveAuthorizer->canFinalApprove($request->user()), 403);

        $validated = $request->validate([
            'final_approval_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($leaveRequest, $validated) {
            if ($leaveRequest->status === 'Supervisor Approved') {
                $this->leaveApprovalGuard->ensureCanApprove($leaveRequest);
                $leaveRequest->update([
                    'status' => 'Approved',
                    'approved_at' => now(),
                    'final_approved_by' => auth()->id(),
                    'final_approval_comment' => $validated['final_approval_comment'] ?? null,
                    'rejection_reason' => null,
                ]);
                $this->leaveBalances->applyUsage($leaveRequest);
                $this->leaveAttendanceSync->syncApprovedLeave($leaveRequest);

                $this->auditLogger->log($leaveRequest->organization_id, 'leave.request.final_approved', $leaveRequest, [
                    'comment' => $validated['final_approval_comment'] ?? null,
                ]);

                DB::afterCommit(fn () => $this->workflowEmail->leaveStatusChanged($leaveRequest, 'Approved', $validated['final_approval_comment'] ?? null));
            }
        });

        return redirect()
            ->route('hrm.leave-requests.index')
            ->with('success', 'Leave request final-approved.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($leaveRequest->organization_id === $this->organizationId($request), 404);
        abort_unless($this->leaveAuthorizer->canReject($request->user(), $leaveRequest), 403);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($leaveRequest, $validated) {
            if ($leaveRequest->status === 'Approved') {
                $this->leaveBalances->reverseUsage($leaveRequest);
                $this->leaveAttendanceSync->removeSyncedLeave($leaveRequest);
            }

            $leaveRequest->update([
                'status' => 'Rejected',
                'approved_at' => null,
                'final_approved_by' => null,
                'final_approval_comment' => null,
                'rejection_reason' => $validated['rejection_reason'],
            ]);

            $this->auditLogger->log($leaveRequest->organization_id, 'leave.request.rejected', $leaveRequest, [
                'reason' => $validated['rejection_reason'],
            ]);

            DB::afterCommit(fn () => $this->workflowEmail->leaveStatusChanged($leaveRequest, 'Rejected', $validated['rejection_reason']));
        });

        return redirect()
            ->route('hrm.leave-requests.index')
            ->with('success', 'Leave request rejected.');
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($leaveRequest->organization_id === $this->organizationId($request), 404);
        abort_unless($this->leaveAuthorizer->canCancel($request->user(), $leaveRequest), 403);

        DB::transaction(function () use ($leaveRequest) {
            $leaveRequest->update([
                'status' => 'Cancelled',
                'supervisor_reviewed_by' => null,
                'supervisor_reviewed_at' => null,
                'supervisor_comment' => null,
                'approved_at' => null,
                'final_approved_by' => null,
                'final_approval_comment' => null,
                'rejection_reason' => null,
            ]);

            $this->auditLogger->log($leaveRequest->organization_id, 'leave.request.cancelled', $leaveRequest, [
                'cancelled_by' => auth()->id(),
            ]);

            DB::afterCommit(fn () => $this->workflowEmail->leaveStatusChanged($leaveRequest, 'Cancelled'));
        });

        return redirect()
            ->route('hrm.leave-requests.index')
            ->with('success', 'Leave request cancelled.');
    }

    private function statuses(): array
    {
        return ['Draft', 'Submitted', 'Supervisor Approved', 'Approved', 'Rejected', 'Cancelled'];
    }

    private function summary(int $organizationId, Request $request): array
    {
        $query = LeaveRequest::query()
            ->forOrganization($organizationId);

        $this->leaveAuthorizer->applyVisibility($query, $request->user());

        $counts = $query->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect($this->statuses())
            ->mapWithKeys(fn (string $status) => [$status => (int) ($counts[$status] ?? 0)])
            ->all();
    }
}
