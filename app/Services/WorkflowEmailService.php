<?php

namespace App\Services;

use App\Models\HRM\AdvanceRequest;
use App\Models\HRM\Employee;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\PayrollRun;
use App\Models\HRM\Timesheet;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class WorkflowEmailService
{
    public function leaveSubmitted(LeaveRequest $leaveRequest): void
    {
        $leaveRequest->loadMissing(['employee.supervisor', 'leaveType']);

        $this->send(
            $leaveRequest->supervisor?->email,
            'Leave request awaiting your approval',
            [
                'A leave request is awaiting supervisor approval.',
                'Employee: '.$leaveRequest->employee?->full_name,
                'Leave type: '.$leaveRequest->leaveType?->name,
                'Dates: '.$leaveRequest->start_date?->toDateString().' to '.$leaveRequest->end_date?->toDateString(),
                'Days: '.$leaveRequest->days_requested,
            ],
            route('hrm.leave-requests.index')
        );
    }

    public function leaveStatusChanged(LeaveRequest $leaveRequest, string $status, ?string $comment = null): void
    {
        $leaveRequest->loadMissing(['employee', 'leaveType']);

        $lines = [
            'Your leave request has been updated.',
            'Status: '.$status,
            'Leave type: '.$leaveRequest->leaveType?->name,
            'Dates: '.$leaveRequest->start_date?->toDateString().' to '.$leaveRequest->end_date?->toDateString(),
        ];

        if (filled($comment)) {
            $lines[] = 'Comment: '.$comment;
        }

        $this->send(
            $leaveRequest->employee?->email,
            'Leave request '.$status,
            $lines,
            route('hrm.leave-requests.index')
        );
    }

    public function leaveReadyForFinalApproval(LeaveRequest $leaveRequest): void
    {
        $leaveRequest->loadMissing(['employee', 'leaveType']);

        $this->send(
            $this->roleEmails($leaveRequest->organization_id, ['HR Admin', 'NGO Admin', 'Super Admin']),
            'Leave request ready for final approval',
            [
                'A leave request has been supervisor-approved and is ready for final approval.',
                'Employee: '.$leaveRequest->employee?->full_name,
                'Leave type: '.$leaveRequest->leaveType?->name,
                'Dates: '.$leaveRequest->start_date?->toDateString().' to '.$leaveRequest->end_date?->toDateString(),
            ],
            route('hrm.leave-requests.index')
        );
    }

    public function advanceSubmitted(AdvanceRequest $advanceRequest): void
    {
        $advanceRequest->loadMissing(['employee.supervisor']);

        $this->send(
            $advanceRequest->employee?->supervisor?->email,
            'Advance request awaiting your approval',
            [
                'An advance request is awaiting approval.',
                'Employee: '.$advanceRequest->employee?->full_name,
                'Request number: '.$advanceRequest->request_number,
                'Purpose: '.$advanceRequest->purpose,
                'Amount requested: '.number_format((float) $advanceRequest->amount_requested, 2).' '.$advanceRequest->currency,
            ],
            route('advance-retirement.index')
        );
    }

    public function advanceStatusChanged(AdvanceRequest $advanceRequest, string $status, ?string $comment = null): void
    {
        $advanceRequest->loadMissing('employee');

        $lines = [
            'Your advance request has been updated.',
            'Request number: '.$advanceRequest->request_number,
            'Status: '.$status,
            'Amount requested: '.number_format((float) $advanceRequest->amount_requested, 2).' '.$advanceRequest->currency,
            'Amount approved: '.number_format((float) $advanceRequest->amount_approved, 2).' '.$advanceRequest->currency,
        ];

        if (filled($comment)) {
            $lines[] = 'Comment: '.$comment;
        }

        $this->send(
            $advanceRequest->employee?->email,
            'Advance request '.$status,
            $lines,
            route('advance-retirement.index')
        );
    }

    public function timesheetSubmitted(Timesheet $timesheet): void
    {
        $timesheet->loadMissing('employee.supervisor');

        $this->send(
            $timesheet->employee?->supervisor?->email,
            'Timesheet awaiting your approval',
            [
                'A timesheet is awaiting approval.',
                'Employee: '.$timesheet->employee?->full_name,
                'Period: '.$timesheet->period_start?->toDateString().' to '.$timesheet->period_end?->toDateString(),
            ],
            route('hrm.timesheets.index')
        );
    }

    public function timesheetStatusChanged(Timesheet $timesheet, string $status, ?string $comment = null): void
    {
        $timesheet->loadMissing('employee');

        $lines = [
            'Your timesheet has been updated.',
            'Status: '.$status,
            'Period: '.$timesheet->period_start?->toDateString().' to '.$timesheet->period_end?->toDateString(),
        ];

        if (filled($comment)) {
            $lines[] = 'Comment: '.$comment;
        }

        $this->send(
            $timesheet->employee?->email,
            'Timesheet '.$status,
            $lines,
            route('hrm.timesheets.index')
        );
    }

    public function payrollStatusChanged(PayrollRun $payrollRun, string $status, ?string $comment = null): void
    {
        $payrollRun->loadMissing('period');

        $lines = [
            'A payroll run has moved to '.$status.'.',
            'Period: '.$payrollRun->period?->period_start?->toDateString().' to '.$payrollRun->period?->period_end?->toDateString(),
            'Net total: '.number_format((float) $payrollRun->net_total, 2),
        ];

        if (filled($comment)) {
            $lines[] = 'Comment: '.$comment;
        }

        $this->send(
            $this->roleEmails($payrollRun->organization_id, ['Finance Manager', 'HR Admin', 'NGO Admin', 'Super Admin']),
            'Payroll run '.$status,
            $lines,
            route('payroll.runs.index', ['run_id' => $payrollRun->id])
        );
    }

    private function roleEmails(int $organizationId, array $roles): array
    {
        return User::query()
            ->where('organization_id', $organizationId)
            ->whereIn('role', $roles)
            ->whereNull('locked_at')
            ->pluck('email')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function send(string|array|null $recipients, string $subject, array $lines, string $url): void
    {
        $recipients = collect((array) $recipients)
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();

        if ($recipients === []) {
            return;
        }

        $body = collect($lines)
            ->filter(fn ($line) => filled($line))
            ->push('')
            ->push('Open SarielERP: '.$url)
            ->push('')
            ->push('This is an automated workflow notification.')
            ->implode(PHP_EOL);

        try {
            Mail::raw($body, function ($message) use ($recipients, $subject): void {
                $message->to($recipients)->subject($subject);
            });
        } catch (Throwable $exception) {
            Log::warning('Workflow email failed to send.', [
                'subject' => $subject,
                'recipients' => $recipients,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
