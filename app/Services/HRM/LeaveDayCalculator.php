<?php

namespace App\Services\HRM;

use App\Models\HRM\CompanyHoliday;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LeaveDayCalculator
{
    public function workingDays(int $organizationId, Carbon $startDate, Carbon $endDate): int
    {
        if ($startDate->greaterThan($endDate)) {
            return 0;
        }

        $holidays = $this->holidays($organizationId, $startDate, $endDate);
        $days = 0;

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if ($date->isWeekend() || $this->isHoliday($date, $holidays)) {
                continue;
            }

            $days++;
        }

        return $days;
    }

    public function isWorkingDay(int $organizationId, Carbon $date): bool
    {
        return ! $date->isWeekend()
            && ! $this->isHoliday($date, $this->holidays($organizationId, $date, $date));
    }

    private function holidays(int $organizationId, Carbon $startDate, Carbon $endDate): Collection
    {
        return CompanyHoliday::query()
            ->where('organization_id', $organizationId)
            ->where(function ($query) use ($startDate, $endDate) {
                $query
                    ->whereBetween('holiday_date', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orWhere('is_recurring', true);
            })
            ->get(['holiday_date', 'is_recurring']);
    }

    private function isHoliday(Carbon $date, Collection $holidays): bool
    {
        return $holidays->contains(function (CompanyHoliday $holiday) use ($date) {
            if ($holiday->is_recurring) {
                return $holiday->holiday_date->format('m-d') === $date->format('m-d');
            }

            return $holiday->holiday_date->isSameDay($date);
        });
    }
}
