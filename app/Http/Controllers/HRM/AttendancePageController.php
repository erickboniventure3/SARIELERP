<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendancePageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $attendanceDate = $request->date('attendance_date')?->toDateString() ?? now()->toDateString();
        $status = $request->string('status')->toString();

        $employees = Employee::query()
            ->forOrganization($organizationId)
            ->whereIn('employment_status', ['Active', 'On Leave'])
            ->with(['department', 'position'])
            ->orderBy('full_name')
            ->get();

        $records = AttendanceRecord::query()
            ->forOrganization($organizationId)
            ->whereDate('attendance_date', $attendanceDate)
            ->get()
            ->keyBy('employee_id');

        $recentRecords = AttendanceRecord::query()
            ->forOrganization($organizationId)
            ->with(['employee.department', 'employee.position'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('attendance_date')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('hrm.attendance.index', [
            'attendanceDate' => $attendanceDate,
            'employees' => $employees,
            'records' => $records,
            'recentRecords' => $recentRecords,
            'statuses' => $this->statuses(),
            'selectedStatus' => $status,
            'summary' => $this->summary($records),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $statuses = $this->statuses();

        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'records' => ['array'],
            'records.*.employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'records.*.status' => ['required', Rule::in($statuses)],
            'records.*.clock_in' => ['nullable', 'date_format:H:i'],
            'records.*.clock_out' => ['nullable', 'date_format:H:i'],
            'records.*.notes' => ['nullable', 'string'],
        ]);

        $attendanceDate = Carbon::parse($validated['attendance_date'])->toDateString();

        foreach ($validated['records'] ?? [] as $record) {
            AttendanceRecord::updateOrCreate(
                [
                    'employee_id' => (int) $record['employee_id'],
                    'attendance_date' => $attendanceDate,
                ],
                [
                    'organization_id' => $organizationId,
                    'clock_in' => $record['clock_in'] ?? null,
                    'clock_out' => $record['clock_out'] ?? null,
                    'status' => $record['status'],
                    'notes' => $record['notes'] ?? null,
                ]
            );
        }

        return redirect()
            ->route('hrm.attendance.index', ['attendance_date' => $attendanceDate])
            ->with('success', 'Attendance saved successfully.');
    }

    private function statuses(): array
    {
        return ['Present', 'Absent', 'Late', 'On Leave', 'Field Work'];
    }

    private function summary($records): array
    {
        return collect($this->statuses())
            ->mapWithKeys(fn (string $status) => [$status => $records->where('status', $status)->count()])
            ->all();
    }
}
