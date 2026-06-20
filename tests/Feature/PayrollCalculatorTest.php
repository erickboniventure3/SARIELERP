<?php

namespace Tests\Feature;

use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\Employee;
use App\Models\HRM\PayrollStatutoryItem;
use App\Models\HRM\SalaryStructure;
use App\Models\Organization;
use App\Services\Payroll\PayrollCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_net_salary_from_basic_salary_allowances_and_deductions(): void
    {
        $organization = $this->createOrganization();

        $employee = Employee::create([
            'organization_id' => $organization->id,
            'employee_code' => 'SERP-001',
            'full_name' => 'Payroll Test Employee',
            'employment_status' => 'Active',
        ]);

        $salary = SalaryStructure::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1000,
            'payment_frequency' => 'Monthly',
            'is_active' => true,
        ]);

        PayrollAllowance::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'name' => 'Transport',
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

        $result = app(PayrollCalculator::class)->calculate($salary);

        $this->assertSame(1000.0, $result['basic_salary']);
        $this->assertSame(150.0, $result['total_allowances']);
        $this->assertSame(80.0, $result['total_deductions']);
        $this->assertSame(1150.0, $result['gross_salary']);
        $this->assertSame(1070.0, $result['net_salary']);
        $this->assertSame(0.0, $result['total_employer_contributions']);
    }

    public function test_it_applies_organization_statutory_items_to_payroll_calculations(): void
    {
        $organization = $this->createOrganization();

        $employee = Employee::create([
            'organization_id' => $organization->id,
            'employee_code' => 'SERP-002',
            'full_name' => 'Statutory Payroll Employee',
            'employment_status' => 'Active',
        ]);

        $salary = SalaryStructure::create([
            'organization_id' => $organization->id,
            'employee_id' => $employee->id,
            'basic_salary' => 1000,
            'payment_frequency' => 'Monthly',
            'is_active' => true,
        ]);

        PayrollStatutoryItem::create([
            'organization_id' => $organization->id,
            'name' => 'Field Allowance',
            'type' => 'Allowance',
            'calculation_type' => 'Fixed Amount',
            'amount' => 100,
            'is_active' => true,
        ]);

        PayrollStatutoryItem::create([
            'organization_id' => $organization->id,
            'name' => 'PAYE',
            'type' => 'Deduction',
            'calculation_type' => 'Percent of Gross',
            'rate' => 10,
            'is_active' => true,
        ]);

        PayrollStatutoryItem::create([
            'organization_id' => $organization->id,
            'name' => 'Employer Social Security',
            'type' => 'Employer Contribution',
            'calculation_type' => 'Percent of Basic',
            'rate' => 5,
            'is_active' => true,
        ]);

        $result = app(PayrollCalculator::class)->calculate($salary);

        $this->assertSame(100.0, $result['total_allowances']);
        $this->assertSame(110.0, $result['total_deductions']);
        $this->assertSame(50.0, $result['total_employer_contributions']);
        $this->assertSame(1100.0, $result['gross_salary']);
        $this->assertSame(990.0, $result['net_salary']);
    }

    private function createOrganization(): Organization
    {
        return Organization::create([
            'id' => 1,
            'name' => 'Payroll Test NGO',
            'slug' => 'payroll-test-ngo',
            'plan' => 'Standard',
            'subscription_status' => 'Active',
            'billing_status' => 'Current',
        ]);
    }
}
