<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\LeaveRequestRequest;
use App\Models\HRM\LeaveRequest;
use App\Services\HRM\HrAuditLogger;
use App\Services\HRM\LeaveApprovalGuardService;
use App\Services\HRM\LeaveAttendanceSyncService;
use App\Services\HRM\LeaveBalanceService;
use App\Services\HRM\LeaveWorkflowAuthorizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveRequestController extends Controller
{
    use ResolvesOrganization;

    public function __construct(
        private readonly LeaveBalanceService $leaveBalances,
        private readonly LeaveAttendanceSyncService $leaveAttendanceSync,
        private readonly LeaveApprovalGuardService $leaveApprovalGuard,
        private readonly HrAuditLogger $auditLogger,
        private readonly LeaveWorkflowAuthorizer $leaveAuthorizer
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = LeaveRequest::query()
            ->where('organization_id', $this->organizationId($request))
            ->with(['employee', 'leaveType']);

        $this->leaveAuthorizer->applyVisibility($query, $request->user());

        return response()->json($query->paginate());
    }

    public function store(LeaveRequestRequest $request): JsonResponse
    {
        abort_unless($this->leaveAuthorizer->canRequestFor($request->user(), (int) $request->input('employee_id')), 403);

        $leaveRequest = DB::transaction(function () use ($request) {
            $leaveRequest = LeaveRequest::create($request->validated() + [
                'organization_id' => $this->organizationId($request),
                'approved_at' => $request->input('status') === 'Approved' ? now() : null,
            ]);

            $this->auditLogger->log($leaveRequest->organization_id, 'leave.request.created', $leaveRequest, [
                'status' => $leaveRequest->status,
                'days_requested' => (float) $leaveRequest->days_requested,
            ]);

            return $leaveRequest;
        });

        return response()->json($leaveRequest, 201);
    }

    public function supervisorApprove(Request $request, LeaveRequest $leaveRequest): JsonResponse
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
            }
        });

        return response()->json($leaveRequest->fresh());
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): JsonResponse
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
            }
        });

        return response()->json($leaveRequest->fresh());
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): JsonResponse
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
        });

        return response()->json($leaveRequest->fresh());
    }
}
