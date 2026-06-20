<?php

namespace App\Services\Payroll;

use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollStatutoryItem;
use App\Models\HRM\SalaryStructure;

class PayrollCalculator
{
    public function calculate(SalaryStructure $salaryStructure): array
    {
        $basicSalary = (float) $salaryStructure->basic_salary;

        $manualAllowances = (float) PayrollAllowance::query()
            ->where('organization_id', $salaryStructure->organization_id)
            ->where('employee_id', $salaryStructure->employee_id)
            ->where('is_recurring', true)
            ->sum('amount');

        $manualDeductions = (float) PayrollDeduction::query()
            ->where('organization_id', $salaryStructure->organization_id)
            ->where('employee_id', $salaryStructure->employee_id)
            ->where('is_recurring', true)
            ->sum('amount');

        $statutoryItems = PayrollStatutoryItem::query()
            ->where('organization_id', $salaryStructure->organization_id)
            ->where('is_active', true)
            ->get();

        $statutoryAllowances = $statutoryItems
            ->where('type', 'Allowance')
            ->sum(fn (PayrollStatutoryItem $item) => $this->calculateItem($item, $basicSalary, $basicSalary + $manualAllowances));

        $grossSalary = $basicSalary + $manualAllowances + $statutoryAllowances;

        $statutoryDeductions = $statutoryItems
            ->where('type', 'Deduction')
            ->sum(fn (PayrollStatutoryItem $item) => $this->calculateItem($item, $basicSalary, $grossSalary));

        $employerContributions = $statutoryItems
            ->where('type', 'Employer Contribution')
            ->sum(fn (PayrollStatutoryItem $item) => $this->calculateItem($item, $basicSalary, $grossSalary));

        $allowances = $manualAllowances + $statutoryAllowances;
        $deductions = $manualDeductions + $statutoryDeductions;

        return [
            'basic_salary' => round($basicSalary, 2),
            'total_allowances' => round($allowances, 2),
            'total_deductions' => round($deductions, 2),
            'total_employer_contributions' => round($employerContributions, 2),
            'gross_salary' => round($grossSalary, 2),
            'net_salary' => round($grossSalary - $deductions, 2),
        ];
    }

    private function calculateItem(PayrollStatutoryItem $item, float $basicSalary, float $grossSalary): float
    {
        return match ($item->calculation_type) {
            'Percent of Basic' => $basicSalary * ((float) $item->rate / 100),
            'Percent of Gross' => $grossSalary * ((float) $item->rate / 100),
            default => (float) $item->amount,
        };
    }
}
