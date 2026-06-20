<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\AdvancePolicy;
use App\Models\HRM\AdvanceRequest;
use App\Models\HRM\AdvanceRequestDocument;
use App\Models\HRM\Employee;
use App\Models\HRM\HrAuditLog;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\User;
use App\Services\HRM\HrAuditLogger;
use App\Services\WorkflowEmailService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdvanceRetirementPageController extends Controller
{
    use ResolvesOrganization;

    public function __construct(
        private readonly HrAuditLogger $auditLogger,
        private readonly WorkflowEmailService $workflowEmail
    )
    {
    }

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $status = $request->string('status')->toString();
        $queue = $request->string('queue')->toString();
        $selectedQueue = array_key_exists($queue, $this->workflowQueueDefinitions()) ? $queue : '';
        $employeeId = $request->integer('employee_id');
        $project = $request->string('project')->toString();
        $policy = AdvancePolicy::forOrganization($organizationId);
        $visibleEmployeeIds = $this->visibleEmployeeIds($request->user(), $organizationId);

        $advances = AdvanceRequest::query()
            ->forOrganization($organizationId)
            ->with(['employee.department', 'requester', 'supervisorReviewer', 'financeReviewer', 'approver', 'returner', 'retirementCloser', 'paymentProof', 'refundReceipt', 'reimbursementDocument', 'documents.uploader', 'items', 'retirementItems.document'])
            ->tap(fn (Builder $query) => $this->applyAdvanceVisibility($query, $request->user(), $organizationId))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($status === '', fn ($query) => $this->applyWorkflowQueue($query, $selectedQueue, $request->user()?->id))
            ->when($employeeId > 0, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($project !== '', fn ($query) => $query->where('project', $project))
            ->latest('requested_date')
            ->paginate(10)
            ->withQueryString();

        $reportBase = AdvanceRequest::query()
            ->where('advance_requests.organization_id', $organizationId)
            ->tap(fn (Builder $query) => $this->applyAdvanceVisibility($query, $request->user(), $organizationId, 'advance_requests.'))
            ->when($status !== '', fn ($query) => $query->where('advance_requests.status', $status))
            ->when($status === '', fn ($query) => $this->applyWorkflowQueue($query, $selectedQueue, $request->user()?->id, 'advance_requests.'))
            ->when($employeeId > 0, fn ($query) => $query->where('advance_requests.employee_id', $employeeId))
            ->when($project !== '', fn ($query) => $query->where('advance_requests.project', $project));

        $auditTrail = HrAuditLog::query()
            ->where('organization_id', $organizationId)
            ->where('auditable_type', AdvanceRequest::class)
            ->whereIn('auditable_id', $advances->getCollection()->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('auditable_id');

        $advanceActions = $advances->getCollection()
            ->mapWithKeys(fn (AdvanceRequest $advanceRequest) => [
                $advanceRequest->id => [
                    'canApprove' => $this->canApproveAdvance($request->user(), $advanceRequest),
                ],
            ]);

        return view('advance-retirement.index', [
            'advances' => $advances,
            'employees' => Employee::query()
                ->forOrganization($organizationId)
                ->whereIn('employment_status', ['Active', 'On Leave'])
                ->when($visibleEmployeeIds !== null, fn ($query) => $query->whereIn('id', $visibleEmployeeIds ?: [0]))
                ->orderBy('full_name')
                ->get(['id', 'employee_code', 'full_name']),
            'statuses' => $this->statuses(),
            'documentTypes' => $this->documentTypes(),
            'paymentMethods' => $this->paymentMethods(),
            'advancePolicy' => $policy,
            'projects' => $this->projectOptions($organizationId),
            'activities' => $this->activityOptions($organizationId),
            'selectedStatus' => $status,
            'selectedQueue' => $selectedQueue,
            'selectedEmployeeId' => $employeeId,
            'selectedProject' => $project,
            'workflowQueues' => $this->workflowQueues($organizationId, $request->user()),
            'auditTrail' => $auditTrail,
            'advanceActions' => $advanceActions,
            'summary' => [
                'total' => $this->visibleAdvanceQuery($organizationId, $request->user())->count(),
                'pending' => $this->visibleAdvanceQuery($organizationId, $request->user())->whereIn('status', ['Draft', 'Submitted', 'Finance Review', 'Supervisor Recommended', 'Correction Required'])->count(),
                'approved' => $this->visibleAdvanceQuery($organizationId, $request->user())->whereIn('status', ['Approved', 'Paid'])->count(),
                'outstanding' => AdvanceRequest::forOrganization($organizationId)
                    ->tap(fn (Builder $query) => $this->applyAdvanceVisibility($query, $request->user(), $organizationId))
                    ->whereIn('status', ['Approved', 'Paid', 'Partially Retired'])
                    ->selectRaw('COALESCE(SUM(CASE WHEN amount_approved > amount_retired THEN amount_approved - amount_retired ELSE 0 END), 0) as total')
                    ->value('total'),
            ],
            'ageingReport' => $this->ageingReport($reportBase),
            'advanceReport' => $this->advanceReport($reportBase),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $policy = AdvancePolicy::forOrganization($organizationId);
        $validated = $this->validateAdvance($request, $organizationId, $policy);
        $this->ensureEmployeeCanRequestAdvance((int) $validated['employee_id'], $organizationId, $policy);

        $items = $this->advanceItemsFrom($validated['items'] ?? [], $organizationId);

        if ($items === [] && isset($validated['amount_requested'])) {
            $items = [[
                'organization_id' => $organizationId,
                'project' => $validated['project'] ?? null,
                'activity' => $validated['activity'] ?? null,
                'item_requested' => $validated['purpose'],
                'number_of_days' => null,
                'location' => $validated['activity_location'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'rate_amount' => (float) $validated['amount_requested'],
                'quantity' => 1,
                'line_total' => (float) $validated['amount_requested'],
                'notes' => null,
            ]];
        }

        $validated['amount_requested'] = collect($items)->sum('line_total');
        $validated['project'] = ($validated['project'] ?? null) ?: ($items[0]['project'] ?? null);

        abort_if($items === [] || $validated['amount_requested'] <= 0, 422, 'Advance request must include at least one item amount.');
        abort_if($policy->require_project && blank($validated['project']), 422, 'Project is required for advance requests.');
        abort_if($policy->maximum_amount && $validated['amount_requested'] > (float) $policy->maximum_amount, 422, 'Advance request exceeds the maximum allowed amount.');

        DB::transaction(function () use ($request, $organizationId, $validated, $items): void {
            $supportingDocuments = $request->file('supporting_documents', []);
            unset($validated['items'], $validated['supporting_documents']);

            $advance = AdvanceRequest::create($validated + [
                'organization_id' => $organizationId,
                'requested_by' => $request->user()->id ?? null,
                'requested_by_signature' => ($validated['requested_by_signature'] ?? null) ?: ($request->user()->name ?? null),
                'requested_signed_at' => now(),
                'request_number' => $this->nextRequestNumber($organizationId),
                'amount_approved' => 0,
                'amount_retired' => 0,
                'currency' => 'TZS',
                'status' => $request->input('submit_action') === 'submit' ? 'Submitted' : 'Draft',
                'submitted_at' => $request->input('submit_action') === 'submit' ? now() : null,
            ]);

            $advance->items()->createMany($items);

            foreach ($supportingDocuments as $index => $file) {
                if (! $file) {
                    continue;
                }

                $path = $file->store("advance-documents/{$advance->id}", 'local');

                $advance->documents()->create([
                    'organization_id' => $organizationId,
                    'document_type' => 'Advance Support',
                    'title' => 'Advance support document '.($index + 1),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'file_size' => $file->getSize() ?: 0,
                    'uploaded_by' => $request->user()->id ?? null,
                ]);
            }

            $this->auditLogger->log($organizationId, 'advance.request.created', $advance, [
                'status' => $advance->status,
                'amount_requested' => (float) $advance->amount_requested,
                'item_count' => count($items),
                'supporting_document_count' => count($supportingDocuments),
            ]);

            if ($advance->status === 'Submitted') {
                DB::afterCommit(fn () => $this->workflowEmail->advanceSubmitted($advance));
            }
        });

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance request saved successfully.');
    }

    public function approve(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless(in_array($advanceRequest->status, ['Submitted', 'Finance Review', 'Supervisor Recommended'], true), 422);
        abort_unless($this->canApproveAdvance($request->user(), $advanceRequest), 403);

        $validated = $request->validate([
            'amount_approved' => ['required', 'numeric', 'min:1', 'max:'.$advanceRequest->amount_requested],
            'budget_available' => ['nullable', 'numeric', 'min:0'],
            'retirement_due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'supervisor_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $advanceRequest->update([
            'status' => 'Approved',
            'amount_approved' => $validated['amount_approved'],
            'supervisor_reviewed_by' => $request->user()->id ?? null,
            'supervisor_signature' => $request->user()->name ?? null,
            'supervisor_signed_at' => now(),
            'supervisor_reviewed_at' => now(),
            'supervisor_comment' => $validated['supervisor_comment'] ?? $advanceRequest->supervisor_comment,
            'approved_by' => $request->user()->id ?? null,
            'approved_by_signature' => $request->user()->name ?? null,
            'approved_signed_at' => now(),
            'approved_at' => now(),
            'budget_available' => $validated['budget_available'] ?? $advanceRequest->budget_available,
            'retirement_due_date' => $validated['retirement_due_date'] ?? now()->addDays(AdvancePolicy::forOrganization($advanceRequest->organization_id)->default_retirement_days)->toDateString(),
        ]);

        $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.supervisor_approved', $advanceRequest, [
            'amount_approved' => (float) $advanceRequest->amount_approved,
            'budget_available' => $advanceRequest->budget_available !== null ? (float) $advanceRequest->budget_available : null,
            'comment' => $validated['supervisor_comment'] ?? null,
        ]);

        $this->workflowEmail->advanceStatusChanged($advanceRequest, 'Approved', $validated['supervisor_comment'] ?? null);

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance request approved by supervisor.');
    }

    public function supervisorRecommend(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless(in_array($advanceRequest->status, ['Submitted', 'Supervisor Review'], true), 422);
        abort_unless($this->canApproveAdvance($request->user(), $advanceRequest), 403);

        $validated = $request->validate([
            'supervisor_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $advanceRequest->update([
            'status' => 'Approved',
            'supervisor_reviewed_by' => $request->user()->id ?? null,
            'supervisor_signature' => $request->user()->name ?? null,
            'supervisor_signed_at' => now(),
            'supervisor_reviewed_at' => now(),
            'supervisor_comment' => $validated['supervisor_comment'] ?? null,
            'approved_by' => $request->user()->id ?? null,
            'approved_by_signature' => $request->user()->name ?? null,
            'approved_signed_at' => now(),
            'approved_at' => now(),
            'amount_approved' => $advanceRequest->amount_requested,
            'retirement_due_date' => now()->addDays(AdvancePolicy::forOrganization($advanceRequest->organization_id)->default_retirement_days)->toDateString(),
        ]);

        $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.supervisor_approved', $advanceRequest, [
            'amount_approved' => (float) $advanceRequest->amount_approved,
            'comment' => $validated['supervisor_comment'] ?? null,
            'legacy_route' => true,
        ]);

        $this->workflowEmail->advanceStatusChanged($advanceRequest, 'Approved', $validated['supervisor_comment'] ?? null);

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance request approved by supervisor.');
    }

    public function markPaid(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless(in_array($advanceRequest->status, ['Approved'], true), 422);

        $validated = $request->validate([
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', Rule::in($this->paymentMethods())],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'payment_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $advanceRequest, $validated): void {
            $paymentDate = isset($validated['payment_date'])
                ? Carbon::parse($validated['payment_date'])
                : now();
            $paymentProof = null;
            $file = $request->file('payment_proof');

            if ($file) {
                $path = $file->store("advance-documents/{$advanceRequest->id}", 'local');
                $paymentProof = $advanceRequest->documents()->create([
                    'organization_id' => $advanceRequest->organization_id,
                    'document_type' => 'Payment Proof',
                    'title' => $validated['payment_reference'] ?? 'Payment proof',
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'file_size' => $file->getSize() ?: 0,
                    'uploaded_by' => $request->user()->id ?? null,
                ]);
            }

            $advanceRequest->update([
                'status' => 'Paid',
                'paid_at' => $paymentDate,
                'payment_date' => $paymentDate->toDateString(),
                'payment_method' => $validated['payment_method'] ?? null,
                'payment_reference' => $validated['payment_reference'] ?? null,
                'payment_proof_document_id' => $paymentProof?->id,
            ]);

            $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.paid', $advanceRequest, [
                'payment_date' => $paymentDate->toDateString(),
                'payment_method' => $validated['payment_method'] ?? null,
                'payment_reference' => $validated['payment_reference'] ?? null,
                'payment_proof_document_id' => $paymentProof?->id,
            ]);

            DB::afterCommit(fn () => $this->workflowEmail->advanceStatusChanged($advanceRequest, 'Paid', $validated['payment_reference'] ?? null));
        });

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance marked as paid.');
    }

    public function recordRefund(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless($advanceRequest->refundDue() > 0, 422);

        $validated = $request->validate([
            'refund_amount' => ['required', 'numeric', 'min:0.01', 'max:'.$advanceRequest->refundDue()],
            'refund_received_at' => ['nullable', 'date'],
            'refund_reference' => ['nullable', 'string', 'max:255'],
            'refund_receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $advanceRequest, $validated): void {
            $file = $request->file('refund_receipt');
            $document = $file
                ? $this->storeAdvanceDocument($advanceRequest, $file, 'Refund Receipt', $validated['refund_reference'] ?? 'Refund receipt', $request->user()->id ?? null)
                : null;

            $refundAmount = (float) $advanceRequest->refund_amount + (float) $validated['refund_amount'];
            $refundDueAfter = max((float) $advanceRequest->unused_balance - $refundAmount, 0);
            $reimbursementDue = $advanceRequest->reimbursementDue();

            $advanceRequest->update([
                'status' => $refundDueAfter <= 0 && $reimbursementDue <= 0 ? 'Retired' : $advanceRequest->status,
                'refund_amount' => $refundAmount,
                'refund_received_at' => $validated['refund_received_at'] ?? now()->toDateString(),
                'refund_reference' => $validated['refund_reference'] ?? null,
                'refund_receipt_document_id' => $document?->id ?? $advanceRequest->refund_receipt_document_id,
                'retirement_closed_at' => $refundDueAfter <= 0 && $reimbursementDue <= 0 ? now() : $advanceRequest->retirement_closed_at,
                'retirement_closed_by' => $refundDueAfter <= 0 && $reimbursementDue <= 0 ? ($request->user()->id ?? null) : $advanceRequest->retirement_closed_by,
            ]);

            $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.refund_recorded', $advanceRequest, [
                'refund_amount' => (float) $validated['refund_amount'],
                'refund_total' => $refundAmount,
                'refund_reference' => $validated['refund_reference'] ?? null,
                'refund_receipt_document_id' => $document?->id,
                'refund_due_after' => $refundDueAfter,
            ]);
        });

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Refund recorded successfully.');
    }

    public function recordReimbursement(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless($advanceRequest->reimbursementDue() > 0, 422);

        $validated = $request->validate([
            'reimbursement_amount' => ['required', 'numeric', 'min:0.01', 'max:'.$advanceRequest->reimbursementDue()],
            'reimbursement_paid_at' => ['nullable', 'date'],
            'reimbursement_reference' => ['nullable', 'string', 'max:255'],
            'reimbursement_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $advanceRequest, $validated): void {
            $file = $request->file('reimbursement_proof');
            $document = $file
                ? $this->storeAdvanceDocument($advanceRequest, $file, 'Reimbursement Proof', $validated['reimbursement_reference'] ?? 'Reimbursement proof', $request->user()->id ?? null)
                : null;

            $reimbursementAmount = (float) $advanceRequest->reimbursement_amount + (float) $validated['reimbursement_amount'];
            $reimbursementDueAfter = max((float) $advanceRequest->amount_overspent - $reimbursementAmount, 0);
            $refundDue = $advanceRequest->refundDue();

            $advanceRequest->update([
                'status' => $reimbursementDueAfter <= 0 && $refundDue <= 0 ? 'Retired' : $advanceRequest->status,
                'reimbursement_amount' => $reimbursementAmount,
                'reimbursement_paid_at' => $validated['reimbursement_paid_at'] ?? now()->toDateString(),
                'reimbursement_reference' => $validated['reimbursement_reference'] ?? null,
                'reimbursement_document_id' => $document?->id ?? $advanceRequest->reimbursement_document_id,
                'retirement_closed_at' => $reimbursementDueAfter <= 0 && $refundDue <= 0 ? now() : $advanceRequest->retirement_closed_at,
                'retirement_closed_by' => $reimbursementDueAfter <= 0 && $refundDue <= 0 ? ($request->user()->id ?? null) : $advanceRequest->retirement_closed_by,
            ]);

            $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.reimbursement_recorded', $advanceRequest, [
                'reimbursement_amount' => (float) $validated['reimbursement_amount'],
                'reimbursement_total' => $reimbursementAmount,
                'reimbursement_reference' => $validated['reimbursement_reference'] ?? null,
                'reimbursement_document_id' => $document?->id,
                'reimbursement_due_after' => $reimbursementDueAfter,
            ]);
        });

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Reimbursement recorded successfully.');
    }

    public function retire(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless(in_array($advanceRequest->status, ['Paid', 'Partially Retired'], true), 422);

        $validated = $request->validate([
            'amount_retired' => ['nullable', 'numeric', 'min:0'],
            'retirement_notes' => ['nullable', 'string', 'max:2000'],
            'retirement_items' => ['nullable', 'array'],
            'retirement_items.*.item_description' => ['nullable', 'string', 'max:255'],
            'retirement_items.*.project' => ['nullable', 'string', 'max:255'],
            'retirement_items.*.activity' => ['nullable', 'string', 'max:255'],
            'retirement_items.*.amount' => ['nullable', 'numeric', 'min:0'],
            'retirement_items.*.document_type' => ['nullable', Rule::in($this->documentTypes())],
            'retirement_items.*.document_title' => ['nullable', 'string', 'max:255'],
            'retirement_items.*.document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'retirement_items.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $retirementRows = collect($validated['retirement_items'] ?? [])
            ->filter(fn (array $row) => filled($row['item_description'] ?? null)
                || filled($row['amount'] ?? null)
                || filled($row['document_file'] ?? null))
            ->values();

        foreach ($retirementRows as $row) {
            if (blank($row['item_description'] ?? null) || (float) ($row['amount'] ?? 0) <= 0) {
                return back()
                    ->withInput()
                    ->withErrors(['retirement_items' => 'Each retirement item must include an item description and amount.']);
            }
        }

        $policy = AdvancePolicy::forOrganization($advanceRequest->organization_id);

        if ($policy->require_evidence_for_retirement) {
            foreach ($retirementRows as $row) {
                if (blank($row['document_file'] ?? null)) {
                    return back()
                        ->withInput()
                        ->withErrors(['retirement_items' => 'Attach a supporting document for each retirement item.']);
                }
            }
        }

        $existingRetired = $advanceRequest->retirementItems()->exists()
            ? (float) $advanceRequest->retirementItems()->sum('amount')
            : (float) $advanceRequest->amount_retired;
        $newRetired = $retirementRows->sum(fn (array $row) => (float) ($row['amount'] ?? 0));
        $amountRetired = $retirementRows->isNotEmpty()
            ? $existingRetired + $newRetired
            : (float) ($validated['amount_retired'] ?? $advanceRequest->amount_retired);

        $status = $amountRetired >= (float) $advanceRequest->amount_approved
            ? 'Retired'
            : 'Partially Retired';
        $unusedBalance = max((float) $advanceRequest->amount_approved - $amountRetired, 0);
        $amountOverspent = max($amountRetired - (float) $advanceRequest->amount_approved, 0);

        if ($status === 'Retired'
            && $policy->require_evidence_for_retirement
            && $advanceRequest->documents()->count() === 0
            && $retirementRows->whereNotNull('document_file')->isEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['retirement_items' => 'Upload at least one supporting document before fully retiring this advance.']);
        }

        DB::transaction(function () use ($request, $advanceRequest, $validated, $retirementRows, $existingRetired, $amountRetired, $status, $unusedBalance, $amountOverspent): void {
            foreach ($retirementRows as $row) {
                $document = null;
                $file = $row['document_file'] ?? null;

                if ($file) {
                    $path = $file->store("advance-documents/{$advanceRequest->id}", 'local');
                    $document = $advanceRequest->documents()->create([
                        'organization_id' => $advanceRequest->organization_id,
                        'document_type' => $row['document_type'] ?? 'Receipt',
                        'title' => $row['document_title'] ?? $row['item_description'],
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'file_size' => $file->getSize() ?: 0,
                        'uploaded_by' => $request->user()->id ?? null,
                    ]);
                }

                $advanceRequest->retirementItems()->create([
                    'organization_id' => $advanceRequest->organization_id,
                    'advance_request_document_id' => $document?->id,
                    'item_description' => $row['item_description'],
                    'project' => $row['project'] ?? null,
                    'activity' => $row['activity'] ?? null,
                    'amount' => (float) $row['amount'],
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            if ($retirementRows->isEmpty() && $amountRetired > $existingRetired) {
                $advanceRequest->retirementItems()->create([
                    'organization_id' => $advanceRequest->organization_id,
                    'advance_request_document_id' => $advanceRequest->documents()->latest()->value('id'),
                    'item_description' => 'Retirement amount',
                    'project' => $advanceRequest->project,
                    'activity' => null,
                    'amount' => $amountRetired - $existingRetired,
                    'notes' => $validated['retirement_notes'] ?? null,
                ]);
            }

            $advanceRequest->update([
                'status' => $status,
                'amount_retired' => $amountRetired,
                'unused_balance' => $unusedBalance,
                'amount_overspent' => $amountOverspent,
                'retired_at' => $status === 'Retired' ? now() : null,
                'retirement_closed_at' => $status === 'Retired' && $unusedBalance <= 0 && $amountOverspent <= 0 ? now() : null,
                'retirement_closed_by' => $status === 'Retired' && $unusedBalance <= 0 && $amountOverspent <= 0 ? ($request->user()->id ?? null) : null,
                'retirement_notes' => $validated['retirement_notes'] ?? null,
            ]);

            $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.retirement_submitted', $advanceRequest, [
                'amount_retired' => $amountRetired,
                'new_retirement_amount' => $retirementRows->sum(fn (array $row) => (float) ($row['amount'] ?? 0)),
                'unused_balance' => $unusedBalance,
                'amount_overspent' => $amountOverspent,
                'status' => $status,
                'item_count' => $retirementRows->count(),
            ]);

            DB::afterCommit(fn () => $this->workflowEmail->advanceStatusChanged($advanceRequest, $status, $validated['retirement_notes'] ?? null));
        });

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance retirement updated.');
    }

    public function reject(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless(in_array($advanceRequest->status, ['Draft', 'Submitted', 'Finance Review', 'Supervisor Recommended', 'Correction Required'], true), 422);
        abort_unless($this->canApproveAdvance($request->user(), $advanceRequest), 403);

        $advanceRequest->update([
            'status' => 'Rejected',
            'approved_by' => $request->user()->id ?? null,
            'approved_at' => now(),
        ]);

        $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.rejected', $advanceRequest, [
            'previous_status' => $advanceRequest->getOriginal('status'),
        ]);

        $this->workflowEmail->advanceStatusChanged($advanceRequest, 'Rejected');

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance request rejected.');
    }

    public function returnForCorrection(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless(in_array($advanceRequest->status, ['Submitted', 'Finance Review', 'Supervisor Recommended'], true), 422);

        $user = $request->user();
        $canReturn = $this->canApproveAdvance($user, $advanceRequest);

        abort_unless($canReturn, 403);

        $validated = $request->validate([
            'return_comment' => ['required', 'string', 'max:2000'],
        ]);

        $advanceRequest->update([
            'status' => 'Correction Required',
            'returned_by' => $request->user()->id ?? null,
            'returned_at' => now(),
            'return_comment' => $validated['return_comment'],
        ]);

        $this->auditLogger->log($advanceRequest->organization_id, 'advance.request.returned_for_correction', $advanceRequest, [
            'comment' => $validated['return_comment'],
            'previous_status' => $advanceRequest->getOriginal('status'),
        ]);

        $this->workflowEmail->advanceStatusChanged($advanceRequest, 'Correction Required', $validated['return_comment']);

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance request returned for correction.');
    }

    public function uploadDocument(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        abort_unless($advanceRequest->organization_id === $this->organizationId($request), 404);
        abort_unless($this->canViewAdvance($request->user(), $advanceRequest), 404);

        $validated = $request->validate([
            'document_type' => ['required', Rule::in($this->documentTypes())],
            'title' => ['required', 'string', 'max:255'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        $file = $request->file('document_file');
        $path = $file->store("advance-documents/{$advanceRequest->id}", 'local');

        $document = $advanceRequest->documents()->create([
            'organization_id' => $advanceRequest->organization_id,
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => $request->user()->id ?? null,
        ]);

        $this->auditLogger->log($advanceRequest->organization_id, 'advance.document.uploaded', $advanceRequest, [
            'document_id' => $document->id,
            'document_type' => $document->document_type,
            'title' => $document->title,
            'file_size' => $document->file_size,
        ]);

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance document uploaded successfully.');
    }

    public function downloadDocument(Request $request, AdvanceRequestDocument $document): StreamedResponse
    {
        abort_unless($document->organization_id === $this->organizationId($request), 404);
        abort_unless($document->advanceRequest && $this->canViewAdvance($request->user(), $document->advanceRequest), 404);
        abort_unless($this->storedFileExists($document->file_path), 404);

        return Storage::disk($this->storedFileDisk($document->file_path))->download($document->file_path, $document->title);
    }

    public function destroyDocument(Request $request, AdvanceRequestDocument $document): RedirectResponse
    {
        abort_unless($document->organization_id === $this->organizationId($request), 404);
        $advanceRequest = $document->advanceRequest;
        abort_unless($advanceRequest && $this->canViewAdvance($request->user(), $advanceRequest), 404);

        Storage::disk($this->storedFileDisk($document->file_path))->delete($document->file_path);
        $document->delete();

        $this->auditLogger->log($advanceRequest->organization_id, 'advance.document.deleted', $advanceRequest, [
            'document_id' => $document->id,
            'document_type' => $document->document_type,
            'title' => $document->title,
        ]);

        return redirect()
            ->route('advance-retirement.index')
            ->with('success', 'Advance document deleted successfully.');
    }

    private function storeAdvanceDocument(AdvanceRequest $advanceRequest, $file, string $documentType, string $title, ?int $uploadedBy): AdvanceRequestDocument
    {
        $path = $file->store("advance-documents/{$advanceRequest->id}", 'local');

        return $advanceRequest->documents()->create([
            'organization_id' => $advanceRequest->organization_id,
            'document_type' => $documentType,
            'title' => $title,
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    private function visibleAdvanceQuery(int $organizationId, ?User $user): Builder
    {
        return $this->applyAdvanceVisibility(
            AdvanceRequest::query()->forOrganization($organizationId),
            $user,
            $organizationId
        );
    }

    private function storedFileExists(string $path): bool
    {
        return Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path);
    }

    private function storedFileDisk(string $path): string
    {
        return Storage::disk('local')->exists($path) ? 'local' : 'public';
    }

    private function applyAdvanceVisibility(Builder $query, ?User $user, int $organizationId, string $prefix = ''): Builder
    {
        $visibleEmployeeIds = $this->visibleEmployeeIds($user, $organizationId);

        return $visibleEmployeeIds === null
            ? $query
            : $query->whereIn($prefix.'employee_id', $visibleEmployeeIds ?: [0]);
    }

    private function canViewAdvance(?User $user, AdvanceRequest $advanceRequest): bool
    {
        if ($this->canViewAllAdvances($user)) {
            return true;
        }

        $visibleEmployeeIds = $this->visibleEmployeeIds($user, $advanceRequest->organization_id);

        return in_array((int) $advanceRequest->employee_id, $visibleEmployeeIds ?? [], true);
    }

    private function canApproveAdvance(?User $user, AdvanceRequest $advanceRequest): bool
    {
        if (! $user?->can('advance.supervisor-approve')) {
            return false;
        }

        $supervisor = $this->employeeForUser($user, $advanceRequest->organization_id);
        $advanceRequest->loadMissing('employee');

        return $supervisor
            && $advanceRequest->employee
            && (int) $advanceRequest->employee->supervisor_id === (int) $supervisor->id;
    }

    private function visibleEmployeeIds(?User $user, int $organizationId): ?array
    {
        if ($this->canViewAllAdvances($user)) {
            return null;
        }

        $employee = $this->employeeForUser($user, $organizationId);

        if (! $employee) {
            return [];
        }

        if ($user?->role === 'Supervisor') {
            return Employee::query()
                ->forOrganization($organizationId)
                ->where(fn (Builder $query) => $query
                    ->where('id', $employee->id)
                    ->orWhere('supervisor_id', $employee->id))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return [(int) $employee->id];
    }

    private function canViewAllAdvances(?User $user): bool
    {
        return ! $user || in_array($user->role, ['Admin', 'NGO Admin', 'HR Admin', 'Finance Manager'], true);
    }

    private function employeeForUser(?User $user, int $organizationId): ?Employee
    {
        if (! $user) {
            return null;
        }

        return Employee::query()
            ->forOrganization($organizationId)
            ->where('email', $user->email)
            ->first();
    }

    private function projectOptions(int $organizationId)
    {
        $projects = collect();

        if (Schema::hasTable('projects')) {
            $projects = $projects->merge(
                Project::query()
                    ->forOrganization($organizationId)
                    ->orderBy('name')
                    ->pluck('name')
            );
        }

        if (Schema::hasTable('advance_requests')) {
            $projects = $projects->merge(
                AdvanceRequest::query()
                    ->forOrganization($organizationId)
                    ->whereNotNull('project')
                    ->where('project', '<>', '')
                    ->pluck('project')
            );
        }

        if (Schema::hasTable('timesheet_entries') && Schema::hasTable('timesheets')) {
            $projects = $projects->merge(
                DB::table('timesheet_entries')
                    ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                    ->where('timesheets.organization_id', $organizationId)
                    ->whereNotNull('timesheet_entries.project')
                    ->where('timesheet_entries.project', '<>', '')
                    ->pluck('timesheet_entries.project')
            );
        }

        return $projects
            ->map(fn ($project) => trim((string) $project))
            ->filter()
            ->unique(fn ($project) => strtolower($project))
            ->sort()
            ->values();
    }

    private function activityOptions(int $organizationId)
    {
        $activities = collect();

        if (Schema::hasTable('project_activities')) {
            $activities = $activities->merge(
                ProjectActivity::query()
                    ->forOrganization($organizationId)
                    ->with('project')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (ProjectActivity $activity) => [
                        'project' => $activity->project?->name,
                        'name' => $activity->name,
                    ])
            );
        }

        if (Schema::hasTable('advance_requests')) {
            $activities = $activities->merge(
                AdvanceRequest::query()
                    ->forOrganization($organizationId)
                    ->whereNotNull('activity')
                    ->where('activity', '<>', '')
                    ->get(['project', 'activity'])
                    ->map(fn (AdvanceRequest $advance) => [
                        'project' => $advance->project,
                        'name' => $advance->activity,
                    ])
            );
        }

        if (Schema::hasTable('timesheet_entries') && Schema::hasTable('timesheets')) {
            $activities = $activities->merge(
                DB::table('timesheet_entries')
                    ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                    ->where('timesheets.organization_id', $organizationId)
                    ->whereNotNull('timesheet_entries.activity')
                    ->where('timesheet_entries.activity', '<>', '')
                    ->select('timesheet_entries.project', 'timesheet_entries.activity')
                    ->distinct()
                    ->get()
                    ->map(fn ($row) => [
                        'project' => $row->project,
                        'name' => $row->activity,
                    ])
            );
        }

        return $activities
            ->filter(fn (array $activity) => filled($activity['name'] ?? null))
            ->unique(fn (array $activity) => strtolower(($activity['project'] ?? '').'|'.$activity['name']))
            ->sortBy('name')
            ->values();
    }

    private function validateAdvance(Request $request, int $organizationId, AdvancePolicy $policy): array
    {
        return $request->validate([
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'purpose' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in($policy->categories ?? AdvancePolicy::defaultCategories())],
            'project' => array_filter([$policy->require_project ? 'required_without:items' : 'nullable', 'string', 'max:255']),
            'funding_source' => ['nullable', 'string', 'max:255'],
            'activity' => ['nullable', 'string', 'max:255'],
            'budget_line' => ['nullable', 'string', 'max:255'],
            'activity_location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'participants' => ['nullable', 'string', 'max:2000'],
            'requested_by_signature' => ['nullable', 'string', 'max:255'],
            'amount_requested' => array_filter(['nullable', 'numeric', 'min:1', $policy->maximum_amount ? 'max:'.$policy->maximum_amount : null]),
            'requested_date' => ['required', 'date'],
            'needed_by' => ['nullable', 'date', 'after_or_equal:requested_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'supporting_documents' => ['nullable', 'array'],
            'supporting_documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'items' => ['nullable', 'array'],
            'items.*.project' => [$policy->require_project ? 'required' : 'nullable', 'string', 'max:255'],
            'items.*.activity' => ['nullable', 'string', 'max:255'],
            'items.*.item_requested' => ['nullable', 'string', 'max:255'],
            'items.*.number_of_days' => ['nullable', 'integer', 'min:1', 'max:366'],
            'items.*.location' => ['nullable', 'string', 'max:255'],
            'items.*.start_date' => ['nullable', 'date'],
            'items.*.end_date' => ['nullable', 'date'],
            'items.*.rate_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function advanceItemsFrom(array $rows, int $organizationId): array
    {
        return collect($rows)
            ->filter(fn (array $row) => filled($row['item_requested'] ?? null) || filled($row['rate_amount'] ?? null))
            ->map(function (array $row) use ($organizationId): array {
                $days = filled($row['number_of_days'] ?? null) ? (int) $row['number_of_days'] : null;
                $quantity = max((int) ($row['quantity'] ?? 1), 1);
                $rate = (float) ($row['rate_amount'] ?? 0);
                $lineTotal = $rate * ($days ?: $quantity);

                return [
                    'organization_id' => $organizationId,
                    'project' => $row['project'] ?? null,
                    'activity' => $row['activity'] ?? null,
                    'item_requested' => $row['item_requested'] ?? 'Advance item',
                    'number_of_days' => $days,
                    'location' => $row['location'] ?? null,
                    'start_date' => $row['start_date'] ?? null,
                    'end_date' => $row['end_date'] ?? null,
                    'rate_amount' => $rate,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                    'notes' => $row['notes'] ?? null,
                ];
            })
            ->values()
            ->all();
    }

    private function ensureEmployeeCanRequestAdvance(int $employeeId, int $organizationId, AdvancePolicy $policy): void
    {
        if (! $policy->block_when_overdue) {
            return;
        }

        $hasOverdue = AdvanceRequest::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employeeId)
            ->whereIn('status', ['Paid', 'Partially Retired'])
            ->whereColumn('amount_approved', '>', 'amount_retired')
            ->whereNotNull('retirement_due_date')
            ->whereDate('retirement_due_date', '<', today())
            ->exists();

        abort_if($hasOverdue, 422, 'Employee has an overdue unretired advance.');
    }

    private function nextRequestNumber(int $organizationId): string
    {
        $next = (int) AdvanceRequest::query()
            ->forOrganization($organizationId)
            ->lockForUpdate()
            ->count() + 1;

        return 'ADV-'.now()->format('Y').'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function statuses(): array
    {
        return ['Draft', 'Submitted', 'Approved', 'Paid', 'Partially Retired', 'Retired', 'Correction Required', 'Rejected'];
    }

    private function documentTypes(): array
    {
        return ['Advance Support', 'Receipt', 'Invoice', 'Payment Voucher', 'Payment Proof', 'Refund Receipt', 'Reimbursement Proof', 'Approval Memo', 'Attendance Sheet', 'Activity Report', 'Payment Sheet', 'Photo Evidence', 'Procurement Documents', 'Signed Participant List', 'Retirement Form', 'Other'];
    }

    private function paymentMethods(): array
    {
        return ['Cash', 'Bank Transfer', 'Mobile Money', 'Cheque', 'Other'];
    }

    private function applyWorkflowQueue($query, string $queue, ?int $userId, string $prefix = '')
    {
        if ($queue === '' || $queue === 'all') {
            return $query;
        }

        if ($queue === 'mine') {
            return $query->where($prefix.'requested_by', $userId ?? 0);
        }

        if ($queue === 'refunds') {
            return $query
                ->whereIn($prefix.'status', ['Partially Retired', 'Retired'])
                ->whereColumn($prefix.'unused_balance', '>', $prefix.'refund_amount');
        }

        if ($queue === 'reimbursements') {
            return $query
                ->whereIn($prefix.'status', ['Retired'])
                ->whereColumn($prefix.'amount_overspent', '>', $prefix.'reimbursement_amount');
        }

        $statuses = $this->workflowQueueDefinitions()[$queue]['statuses'] ?? null;

        return $statuses === null ? $query : $query->whereIn($prefix.'status', $statuses);
    }

    private function workflowQueues(int $organizationId, ?User $user): array
    {
        return collect($this->workflowQueueDefinitions())
            ->map(function (array $queue, string $key) use ($organizationId, $user): array {
                $query = AdvanceRequest::query()->forOrganization($organizationId);
                $this->applyAdvanceVisibility($query, $user, $organizationId);
                $this->applyWorkflowQueue($query, $key, $user?->id);

                $queue['count'] = $query->count();

                return $queue;
            })
            ->all();
    }

    private function workflowQueueDefinitions(): array
    {
        return [
            'all' => [
                'label' => 'All',
                'statuses' => null,
                'icon' => 'fas fa-list',
                'theme' => 'primary',
            ],
            'mine' => [
                'label' => 'My Requests',
                'statuses' => null,
                'icon' => 'fas fa-user',
                'theme' => 'secondary',
            ],
            'supervisor' => [
                'label' => 'Supervisor Approval',
                'statuses' => ['Submitted', 'Finance Review', 'Supervisor Recommended'],
                'icon' => 'fas fa-user-check',
                'theme' => 'info',
            ],
            'payment' => [
                'label' => 'Awaiting Payment',
                'statuses' => ['Approved'],
                'icon' => 'fas fa-money-bill-wave',
                'theme' => 'success',
            ],
            'retirement' => [
                'label' => 'Awaiting Retirement',
                'statuses' => ['Paid', 'Partially Retired'],
                'icon' => 'fas fa-receipt',
                'theme' => 'teal',
            ],
            'retired' => [
                'label' => 'Retired',
                'statuses' => ['Retired'],
                'icon' => 'fas fa-check-double',
                'theme' => 'primary',
            ],
            'refunds' => [
                'label' => 'Refunds',
                'statuses' => null,
                'icon' => 'fas fa-undo',
                'theme' => 'warning',
            ],
            'reimbursements' => [
                'label' => 'Reimbursements',
                'statuses' => null,
                'icon' => 'fas fa-hand-holding-usd',
                'theme' => 'info',
            ],
            'returned' => [
                'label' => 'Returned / Rejected',
                'statuses' => ['Correction Required', 'Rejected'],
                'icon' => 'fas fa-reply',
                'theme' => 'danger',
            ],
        ];
    }

    private function ageingReport($baseQuery): array
    {
        $openStatuses = ['Approved', 'Paid', 'Partially Retired'];
        $open = (clone $baseQuery)
            ->whereIn('advance_requests.status', $openStatuses)
            ->whereColumn('advance_requests.amount_approved', '>', 'advance_requests.amount_retired');

        return [
            'overdue' => (clone $open)
                ->whereNotNull('advance_requests.retirement_due_date')
                ->whereDate('advance_requests.retirement_due_date', '<', today())
                ->count(),
            'due_soon' => (clone $open)
                ->whereBetween('advance_requests.retirement_due_date', [today()->toDateString(), today()->addDays(7)->toDateString()])
                ->count(),
            'partial' => (clone $baseQuery)
                ->where('advance_requests.status', 'Partially Retired')
                ->count(),
            'retired' => (clone $baseQuery)
                ->where('advance_requests.status', 'Retired')
                ->count(),
            'outstanding_total' => (clone $open)
                ->selectRaw('COALESCE(SUM(CASE WHEN advance_requests.amount_approved > advance_requests.amount_retired THEN advance_requests.amount_approved - advance_requests.amount_retired ELSE 0 END), 0) as total')
                ->value('total'),
            'overdue_items' => (clone $open)
                ->whereNotNull('advance_requests.retirement_due_date')
                ->whereDate('advance_requests.retirement_due_date', '<', today())
                ->with('employee')
                ->orderBy('advance_requests.retirement_due_date')
                ->limit(5)
                ->get(),
            'by_employee' => (clone $open)
                ->join('employees', 'employees.id', '=', 'advance_requests.employee_id')
                ->selectRaw('employees.full_name, COUNT(*) as count, COALESCE(SUM(CASE WHEN advance_requests.amount_approved > advance_requests.amount_retired THEN advance_requests.amount_approved - advance_requests.amount_retired ELSE 0 END), 0) as outstanding')
                ->groupBy('employees.full_name')
                ->orderByDesc('outstanding')
                ->limit(5)
                ->get(),
            'by_project' => (clone $open)
                ->selectRaw('COALESCE(advance_requests.project, "Unassigned") as project_name, COUNT(*) as count, COALESCE(SUM(CASE WHEN advance_requests.amount_approved > advance_requests.amount_retired THEN advance_requests.amount_approved - advance_requests.amount_retired ELSE 0 END), 0) as outstanding')
                ->groupBy('project_name')
                ->orderByDesc('outstanding')
                ->limit(5)
                ->get(),
        ];
    }

    private function advanceReport($baseQuery): array
    {
        return [
            'pending_requests' => (clone $baseQuery)
                ->whereIn('advance_requests.status', ['Draft', 'Submitted', 'Finance Review', 'Supervisor Recommended', 'Correction Required'])
                ->count(),
            'approved_advances' => (clone $baseQuery)
                ->where('advance_requests.status', 'Approved')
                ->count(),
            'paid_advances' => (clone $baseQuery)
                ->where('advance_requests.status', 'Paid')
                ->count(),
            'unretired_advances' => (clone $baseQuery)
                ->whereIn('advance_requests.status', ['Paid', 'Partially Retired'])
                ->whereColumn('advance_requests.amount_approved', '>', 'advance_requests.amount_retired')
                ->count(),
            'overdue_retirements' => (clone $baseQuery)
                ->whereIn('advance_requests.status', ['Paid', 'Partially Retired'])
                ->whereColumn('advance_requests.amount_approved', '>', 'advance_requests.amount_retired')
                ->whereNotNull('advance_requests.retirement_due_date')
                ->whereDate('advance_requests.retirement_due_date', '<', today())
                ->count(),
            'retired_advances' => (clone $baseQuery)
                ->where('advance_requests.status', 'Retired')
                ->count(),
            'refunds_pending' => (clone $baseQuery)
                ->whereIn('advance_requests.status', ['Partially Retired', 'Retired'])
                ->whereColumn('advance_requests.unused_balance', '>', 'advance_requests.refund_amount')
                ->count(),
            'reimbursements_pending' => (clone $baseQuery)
                ->where('advance_requests.status', 'Retired')
                ->whereColumn('advance_requests.amount_overspent', '>', 'advance_requests.reimbursement_amount')
                ->count(),
            'by_project' => (clone $baseQuery)
                ->selectRaw('COALESCE(advance_requests.project, "Unassigned") as label, COUNT(*) as count, COALESCE(SUM(advance_requests.amount_requested), 0) as requested, COALESCE(SUM(advance_requests.amount_approved), 0) as approved')
                ->groupBy('label')
                ->orderByDesc('requested')
                ->limit(5)
                ->get(),
            'by_staff' => (clone $baseQuery)
                ->join('employees', 'employees.id', '=', 'advance_requests.employee_id')
                ->selectRaw('employees.full_name as label, COUNT(*) as count, COALESCE(SUM(advance_requests.amount_requested), 0) as requested, COALESCE(SUM(advance_requests.amount_approved), 0) as approved')
                ->groupBy('employees.full_name')
                ->orderByDesc('requested')
                ->limit(5)
                ->get(),
            'by_donor' => (clone $baseQuery)
                ->selectRaw('COALESCE(advance_requests.funding_source, "Unassigned") as label, COUNT(*) as count, COALESCE(SUM(advance_requests.amount_requested), 0) as requested, COALESCE(SUM(advance_requests.amount_approved), 0) as approved')
                ->groupBy('label')
                ->orderByDesc('requested')
                ->limit(5)
                ->get(),
            'by_budget_line' => (clone $baseQuery)
                ->selectRaw('COALESCE(advance_requests.budget_line, "Unassigned") as label, COUNT(*) as count, COALESCE(SUM(advance_requests.amount_requested), 0) as requested, COALESCE(SUM(advance_requests.amount_approved), 0) as approved')
                ->groupBy('label')
                ->orderByDesc('requested')
                ->limit(5)
                ->get(),
        ];
    }
}
