<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\CompanyHoliday;
use App\Models\HRM\Employee;
use App\Models\HRM\LeaveRequest;
use App\Services\HRM\LeaveDayCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LeaveCalendarPageController extends Controller
{
    use ResolvesOrganization;

    public function __construct(private readonly LeaveDayCalculator $leaveDayCalculator)
    {
    }

    public function __invoke(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $mode = in_array($request->string('mode')->toString(), ['week', 'month'], true)
            ? $request->string('mode')->toString()
            : 'month';
        $anchorDate = $this->anchorDate($request->input('period_date'));
        $employeeId = $request->integer('employee_id');

        [$periodStart, $periodEnd] = $this->periodRange($anchorDate, $mode);
        $calendarStart = $periodStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $periodEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $employees = Employee::query()
            ->forOrganization($organizationId)
            ->whereIn('employment_status', ['Active', 'On Leave'])
            ->orderBy('full_name')
            ->get(['id', 'employee_code', 'full_name']);

        $leaveRequests = LeaveRequest::query()
            ->forOrganization($organizationId)
            ->where('status', 'Approved')
            ->with(['employee.department', 'leaveType'])
            ->whereDate('start_date', '<=', $calendarEnd->toDateString())
            ->whereDate('end_date', '>=', $calendarStart->toDateString())
            ->when($employeeId > 0, fn ($query) => $query->where('employee_id', $employeeId))
            ->orderBy('start_date')
            ->get();

        $eventsByDate = $this->eventsByDate($leaveRequests, $calendarStart, $calendarEnd);
        $holidaysByDate = $this->holidaysByDate($organizationId, $calendarStart, $calendarEnd);

        return view('hrm.leave-calendar.index', [
            'employees' => $employees,
            'selectedEmployeeId' => $employeeId,
            'mode' => $mode,
            'periodDate' => $anchorDate->toDateString(),
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'previousPeriodDate' => $this->shiftPeriod($anchorDate, $mode, -1)->toDateString(),
            'nextPeriodDate' => $this->shiftPeriod($anchorDate, $mode, 1)->toDateString(),
            'calendarWeeks' => $this->calendarWeeks($calendarStart, $calendarEnd, $periodStart, $periodEnd, $eventsByDate, $holidaysByDate),
            'absenceRows' => $this->absenceRows($leaveRequests, $periodStart, $periodEnd),
            'summary' => $this->summary($leaveRequests, $periodStart, $periodEnd),
        ]);
    }

    private function anchorDate(?string $value): Carbon
    {
        if (! $value) {
            return now();
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return now();
        }
    }

    private function periodRange(Carbon $anchorDate, string $mode): array
    {
        if ($mode === 'week') {
            return [
                $anchorDate->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(),
                $anchorDate->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
            ];
        }

        return [
            $anchorDate->copy()->startOfMonth()->startOfDay(),
            $anchorDate->copy()->endOfMonth()->endOfDay(),
        ];
    }

    private function shiftPeriod(Carbon $anchorDate, string $mode, int $step): Carbon
    {
        return $mode === 'week'
            ? $anchorDate->copy()->addWeeks($step)
            : $anchorDate->copy()->addMonthsNoOverflow($step);
    }

    private function eventsByDate(Collection $leaveRequests, Carbon $calendarStart, Carbon $calendarEnd): Collection
    {
        $events = collect();

        foreach ($leaveRequests as $leaveRequest) {
            $start = $leaveRequest->start_date->greaterThan($calendarStart) ? $leaveRequest->start_date->copy() : $calendarStart->copy();
            $end = $leaveRequest->end_date->lessThan($calendarEnd) ? $leaveRequest->end_date->copy() : $calendarEnd->copy();

            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                $events->push([
                    'date' => $date->toDateString(),
                    'request' => $leaveRequest,
                ]);
            }
        }

        return $events->groupBy('date');
    }

    private function calendarWeeks(
        Carbon $calendarStart,
        Carbon $calendarEnd,
        Carbon $periodStart,
        Carbon $periodEnd,
        Collection $eventsByDate,
        Collection $holidaysByDate
    ): Collection {
        $days = collect();

        for ($date = $calendarStart->copy(); $date->lte($calendarEnd); $date->addDay()) {
            $dateKey = $date->toDateString();

            $days->push([
                'date' => $date->copy(),
                'in_period' => $date->betweenIncluded($periodStart, $periodEnd),
                'is_today' => $date->isToday(),
                'is_weekend' => $date->isWeekend(),
                'holidays' => $holidaysByDate->get($dateKey, collect()),
                'events' => $eventsByDate->get($dateKey, collect())->pluck('request'),
            ]);
        }

        return $days->chunk(7);
    }

    private function absenceRows(Collection $leaveRequests, Carbon $periodStart, Carbon $periodEnd): Collection
    {
        return $leaveRequests
            ->filter(fn (LeaveRequest $leaveRequest) => $this->overlapDays($leaveRequest, $periodStart, $periodEnd) > 0)
            ->map(fn (LeaveRequest $leaveRequest) => [
                'request' => $leaveRequest,
                'overlap_start' => $leaveRequest->start_date->greaterThan($periodStart) ? $leaveRequest->start_date : $periodStart,
                'overlap_end' => $leaveRequest->end_date->lessThan($periodEnd) ? $leaveRequest->end_date : $periodEnd,
                'days_in_period' => $this->overlapWorkingDays($leaveRequest, $periodStart, $periodEnd),
            ])
            ->values();
    }

    private function summary(Collection $leaveRequests, Carbon $periodStart, Carbon $periodEnd): array
    {
        $rows = $this->absenceRows($leaveRequests, $periodStart, $periodEnd);

        return [
            'employees_away' => $rows->pluck('request.employee_id')->unique()->count(),
            'approved_absences' => $rows->count(),
            'calendar_days' => $rows->sum('days_in_period'),
            'leave_types' => $rows->pluck('request.leaveType.name')->filter()->unique()->count(),
        ];
    }

    private function overlapDays(LeaveRequest $leaveRequest, Carbon $periodStart, Carbon $periodEnd): int
    {
        $start = $leaveRequest->start_date->greaterThan($periodStart) ? $leaveRequest->start_date : $periodStart;
        $end = $leaveRequest->end_date->lessThan($periodEnd) ? $leaveRequest->end_date : $periodEnd;

        if ($start->greaterThan($end)) {
            return 0;
        }

        return $start->diffInDays($end) + 1;
    }

    private function overlapWorkingDays(LeaveRequest $leaveRequest, Carbon $periodStart, Carbon $periodEnd): int
    {
        $start = $leaveRequest->start_date->greaterThan($periodStart) ? $leaveRequest->start_date : $periodStart;
        $end = $leaveRequest->end_date->lessThan($periodEnd) ? $leaveRequest->end_date : $periodEnd;

        return $this->leaveDayCalculator->workingDays($leaveRequest->organization_id, $start, $end);
    }

    private function holidaysByDate(int $organizationId, Carbon $calendarStart, Carbon $calendarEnd): Collection
    {
        $holidays = CompanyHoliday::query()
            ->where('organization_id', $organizationId)
            ->where(function ($query) use ($calendarStart, $calendarEnd) {
                $query
                    ->whereBetween('holiday_date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
                    ->orWhere('is_recurring', true);
            })
            ->get();

        $byDate = collect();

        for ($date = $calendarStart->copy(); $date->lte($calendarEnd); $date->addDay()) {
            $matches = $holidays->filter(function (CompanyHoliday $holiday) use ($date) {
                if ($holiday->is_recurring) {
                    return $holiday->holiday_date->format('m-d') === $date->format('m-d');
                }

                return $holiday->holiday_date->isSameDay($date);
            });

            if ($matches->isNotEmpty()) {
                $byDate->put($date->toDateString(), $matches->values());
            }
        }

        return $byDate;
    }
}
