<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\Employee;
use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollItem;
use App\Models\HRM\PayrollRun;
use App\Models\HRM\Payslip;
use App\Models\HRM\SalaryStructure;
use App\Models\Organization;
use App\Services\TenantBranding;
use Carbon\CarbonImmutable;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PayslipPageController extends Controller
{
    use ResolvesOrganization;

    public function __construct(private readonly TenantBranding $tenantBranding)
    {
    }

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $runId = $request->integer('payroll_run_id');
        $employeeId = $request->integer('employee_id');
        $selectedMonth = $request->string('month')->toString();
        $monthStart = preg_match('/^\d{4}-\d{2}$/', $selectedMonth)
            ? CarbonImmutable::createFromFormat('Y-m', $selectedMonth)->startOfMonth()
            : null;
        $canViewPayroll = $request->user()?->can('payroll.view') ?? false;
        $ownEmployeeId = $this->employeeIdForUser($organizationId, $request);

        if (! $canViewPayroll) {
            $employeeId = $ownEmployeeId ?: 0;
        }

        $runs = PayrollRun::query()
            ->forOrganization($organizationId)
            ->whereIn('status', ['Approved', 'Paid'])
            ->with('period')
            ->latest()
            ->get();

        $payrollItems = PayrollItem::query()
            ->forOrganization($organizationId)
            ->whereHas('run', fn ($query) => $query->whereIn('status', ['Approved', 'Paid']))
            ->with(['employee.department', 'employee.position', 'run.period', 'payslip'])
            ->when($runId > 0, fn ($query) => $query->where('payroll_run_id', $runId))
            ->when($employeeId > 0, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($monthStart, fn ($query) => $query->whereHas('run.period', function ($query) use ($monthStart) {
                $query
                    ->whereDate('period_start', '<=', $monthStart->endOfMonth())
                    ->whereDate('period_end', '>=', $monthStart);
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('payroll.payslips.index', [
            'payrollItems' => $payrollItems,
            'runs' => $runs,
            'employees' => Employee::query()
                ->forOrganization($organizationId)
                ->when(! $canViewPayroll, fn ($query) => $query->whereKey($ownEmployeeId ?: 0))
                ->orderBy('full_name')
                ->get(['id', 'employee_code', 'full_name']),
            'selectedRunId' => $runId,
            'selectedEmployeeId' => $employeeId,
            'selectedMonth' => $monthStart?->format('Y-m') ?? '',
            'monthOptions' => $runs
                ->map(fn (PayrollRun $run) => $run->period?->period_start?->format('Y-m'))
                ->filter()
                ->unique()
                ->values(),
            'canViewPayroll' => $canViewPayroll,
            'summary' => [
                'generated' => Payslip::query()
                    ->forOrganization($organizationId)
                    ->when(! $canViewPayroll, fn ($query) => $query->where('employee_id', $ownEmployeeId ?: 0))
                    ->count(),
                'available_items' => PayrollItem::forOrganization($organizationId)
                    ->when(! $canViewPayroll, fn ($query) => $query->where('employee_id', $ownEmployeeId ?: 0))
                    ->whereHas('run', fn ($query) => $query->whereIn('status', ['Approved', 'Paid']))
                    ->count(),
                'net_total' => PayrollItem::forOrganization($organizationId)
                    ->when(! $canViewPayroll, fn ($query) => $query->where('employee_id', $ownEmployeeId ?: 0))
                    ->whereHas('run', fn ($query) => $query->whereIn('status', ['Approved', 'Paid']))
                    ->sum('net_salary'),
            ],
        ]);
    }

    public function download(Request $request, Payslip $payslip): Response
    {
        $organizationId = $this->organizationId($request);
        abort_unless($payslip->organization_id === $organizationId, 404);

        if (! ($request->user()?->can('payroll.view') ?? false)) {
            abort_unless($payslip->employee_id === $this->employeeIdForUser($organizationId, $request), 403);
        }

        $data = $this->payslipViewData($payslip, $organizationId);
        $fileName = str($payslip->payslip_number)->replace(['/', '\\', ' '], '-')->append('.pdf')->toString();

        return Pdf::loadView('payroll.payslips.pdf', $data)
            ->setPaper('a4')
            ->download($fileName);
    }

    public function generate(Request $request, PayrollItem $payrollItem): RedirectResponse
    {
        abort_unless($payrollItem->organization_id === $this->organizationId($request), 404);
        abort_unless($request->user()?->can('payroll.manage') ?? false, 403);
        abort_unless(in_array($payrollItem->run->status, ['Approved', 'Paid'], true), 403);

        $payslip = Payslip::firstOrCreate(
            ['payroll_item_id' => $payrollItem->id],
            [
                'organization_id' => $payrollItem->organization_id,
                'employee_id' => $payrollItem->employee_id,
                'payslip_number' => sprintf('PS-%s-%06d', now()->format('Ym'), $payrollItem->id),
                'generated_at' => now(),
            ]
        );

        return redirect()
            ->route('payroll.payslips.show', $payslip)
            ->with('success', 'Payslip generated successfully.');
    }

    public function show(Request $request, Payslip $payslip): View
    {
        $organizationId = $this->organizationId($request);
        abort_unless($payslip->organization_id === $organizationId, 404);

        if (! ($request->user()?->can('payroll.view') ?? false)) {
            abort_unless($payslip->employee_id === $this->employeeIdForUser($organizationId, $request), 403);
        }

        return view('payroll.payslips.show', $this->payslipViewData($payslip, $organizationId));
    }

    private function payslipViewData(Payslip $payslip, int $organizationId): array
    {
        $payslip->load([
            'employee.department',
            'employee.position',
            'employee.employmentDetail',
            'item.run.period',
            'item.run.approvals.approver',
        ]);

        $organization = Organization::query()->find($organizationId);
        $salaryStructure = SalaryStructure::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $payslip->employee_id)
            ->where('is_active', true)
            ->latest()
            ->first();
        $breakdown = $this->payslipBreakdown($payslip->item);

        return [
            'payslip' => $payslip,
            'branding' => $this->tenantBranding->forOrganization($organization),
            'organization' => $organization,
            'salaryStructure' => $salaryStructure,
            'earnings' => $this->earningsRows($payslip->item, $breakdown['allowances']),
            'deductions' => $this->deductionRows($payslip->item, $breakdown['deductions']),
            'netPayWords' => $this->amountInWords((float) $payslip->item->net_salary),
            'approvals' => $this->approvalSummary($payslip),
        ];
    }

    private function employeeIdForUser(int $organizationId, Request $request): ?int
    {
        $email = $request->user()?->email;

        if (! $email) {
            return null;
        }

        return Employee::query()
            ->where('organization_id', $organizationId)
            ->where('email', $email)
            ->value('id');
    }

    private function payslipBreakdown(PayrollItem $item): array
    {
        $allowanceLines = PayrollAllowance::query()
            ->where('organization_id', $item->organization_id)
            ->where('employee_id', $item->employee_id)
            ->where(function ($query) use ($item) {
                $query->where('payroll_item_id', $item->id)
                    ->orWhere(function ($query) {
                        $query->whereNull('payroll_item_id')->where('is_recurring', true);
                    });
            })
            ->orderBy('name')
            ->get(['name', 'type', 'amount'])
            ->map(fn (PayrollAllowance $allowance) => [
                'label' => $allowance->name,
                'type' => $allowance->type,
                'amount' => (float) $allowance->amount,
            ])
            ->values()
            ->all();

        $deductionLines = PayrollDeduction::query()
            ->where('organization_id', $item->organization_id)
            ->where('employee_id', $item->employee_id)
            ->where(function ($query) use ($item) {
                $query->where('payroll_item_id', $item->id)
                    ->orWhere(function ($query) {
                        $query->whereNull('payroll_item_id')->where('is_recurring', true);
                    });
            })
            ->orderBy('name')
            ->get(['name', 'type', 'amount'])
            ->map(fn (PayrollDeduction $deduction) => [
                'label' => $deduction->name,
                'type' => $deduction->type,
                'amount' => (float) $deduction->amount,
            ])
            ->values()
            ->all();

        return [
            'allowances' => $this->reconciledLines($allowanceLines, (float) $item->total_allowances, 'Organization/statutory allowances'),
            'deductions' => $this->reconciledLines($deductionLines, (float) $item->total_deductions, 'Organization/statutory deductions'),
            'employer_contributions' => $this->contributionLines((float) $item->total_employer_contributions),
        ];
    }

    private function reconciledLines(array $lines, float $expectedTotal, string $remainderLabel): array
    {
        $lineTotal = array_sum(array_column($lines, 'amount'));
        $remainder = round($expectedTotal - $lineTotal, 2);

        if ($remainder > 0) {
            $lines[] = [
                'label' => $remainderLabel,
                'type' => 'System',
                'amount' => $remainder,
            ];
        }

        if ($remainder < 0) {
            $lines[] = [
                'label' => 'Payroll adjustment',
                'type' => 'System',
                'amount' => $remainder,
            ];
        }

        if ($expectedTotal === 0.0 && $lines === []) {
            $lines[] = [
                'label' => 'None',
                'type' => '',
                'amount' => 0,
            ];
        }

        return $lines;
    }

    private function contributionLines(float $total): array
    {
        if ($total <= 0) {
            return [[
                'label' => 'None',
                'type' => '',
                'amount' => 0,
            ]];
        }

        return [[
            'label' => 'Employer statutory contributions',
            'type' => 'Employer',
            'amount' => $total,
        ]];
    }

    private function earningsRows(PayrollItem $item, array $allowances): array
    {
        $housing = $this->sumLines($allowances, fn (array $line) => $this->lineMatches($line, ['housing']));
        $transport = $this->sumLines($allowances, fn (array $line) => $this->lineMatches($line, ['transport']));
        $communication = $this->sumLines($allowances, fn (array $line) => $this->lineMatches($line, ['communication']));
        $overtime = $this->sumLines($allowances, fn (array $line) => $this->lineMatches($line, ['overtime']));
        $known = $housing + $transport + $communication + $overtime;
        $other = max(0, round((float) $item->total_allowances - $known, 2));

        return [
            ['label' => 'Basic Salary', 'amount' => (float) $item->basic_salary, 'emphasis' => false],
            ['label' => 'Housing Allowance', 'amount' => $housing, 'emphasis' => false],
            ['label' => 'Transport Allowance', 'amount' => $transport, 'emphasis' => false],
            ['label' => 'Communication Allowance', 'amount' => $communication, 'emphasis' => false],
            ['label' => 'Overtime', 'amount' => $overtime, 'emphasis' => false],
            ['label' => 'Other Allowances', 'amount' => $other, 'emphasis' => false],
            ['label' => 'Gross Pay', 'amount' => (float) $item->gross_salary, 'emphasis' => true],
        ];
    }

    private function deductionRows(PayrollItem $item, array $deductions): array
    {
        $paye = $this->sumLines($deductions, fn (array $line) => $this->lineMatches($line, ['paye']));
        $socialSecurity = $this->sumLines($deductions, fn (array $line) => $this->lineMatches($line, ['social security', 'nssf', 'zssf']));
        $healthInsurance = $this->sumLines($deductions, fn (array $line) => $this->lineMatches($line, ['health insurance']));
        $salaryAdvance = $this->sumLines($deductions, fn (array $line) => $this->lineMatches($line, ['salary advance']));
        $loan = $this->sumLines($deductions, fn (array $line) => $this->lineMatches($line, ['loan']));
        $known = $paye + $socialSecurity + $healthInsurance + $salaryAdvance + $loan;
        $other = max(0, round((float) $item->total_deductions - $known, 2));

        return [
            ['label' => 'PAYE', 'amount' => $paye, 'emphasis' => false],
            ['label' => 'Social Security/NSSF/ZSSF', 'amount' => $socialSecurity, 'emphasis' => false],
            ['label' => 'Health Insurance', 'amount' => $healthInsurance, 'emphasis' => false],
            ['label' => 'Salary Advance', 'amount' => $salaryAdvance, 'emphasis' => false],
            ['label' => 'Loan Deduction', 'amount' => $loan, 'emphasis' => false],
            ['label' => 'Other Deductions', 'amount' => $other, 'emphasis' => false],
            ['label' => 'Total Deductions', 'amount' => (float) $item->total_deductions, 'emphasis' => true],
        ];
    }

    private function sumLines(array $lines, callable $predicate): float
    {
        return round(array_sum(array_map(
            fn (array $line) => $predicate($line) ? (float) $line['amount'] : 0,
            $lines
        )), 2);
    }

    private function lineMatches(array $line, array $needles): bool
    {
        $haystack = str($line['label'].' '.$line['type'])->lower()->toString();

        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function approvalSummary(Payslip $payslip): array
    {
        $review = $payslip->item->run->approvals
            ->where('status', 'Reviewed')
            ->sortByDesc('approved_at')
            ->first();
        $approval = $payslip->item->run->approvals
            ->where('status', 'Approved')
            ->sortByDesc('approved_at')
            ->first();

        return [
            'prepared_by' => $payslip->item->run->created_by ? 'Payroll Officer' : 'Payroll Officer',
            'reviewed_by' => $review?->approver?->name,
            'approved_by' => $approval?->approver?->name,
            'date' => $approval?->approved_at ?? $payslip->generated_at ?? $payslip->created_at,
        ];
    }

    private function amountInWords(float $amount): string
    {
        $whole = (int) floor($amount);
        $cents = (int) round(($amount - $whole) * 100);
        $words = $this->numberToWords($whole);

        if ($cents > 0) {
            $words .= ' and '.$this->numberToWords($cents).' cents';
        }

        return str($words)->title()->append(' Only')->toString();
    }

    private function numberToWords(int $number): string
    {
        if ($number === 0) {
            return 'zero';
        }

        $units = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
        $scales = [
            1000000000 => 'billion',
            1000000 => 'million',
            1000 => 'thousand',
            100 => 'hundred',
        ];

        foreach ($scales as $value => $label) {
            if ($number >= $value) {
                $prefix = $this->numberToWords(intdiv($number, $value)).' '.$label;
                $remainder = $number % $value;

                return $remainder > 0 ? $prefix.' '.$this->numberToWords($remainder) : $prefix;
            }
        }

        if ($number >= 20) {
            $words = $tens[intdiv($number, 10)];
            $remainder = $number % 10;

            return $remainder > 0 ? $words.'-'.$units[$remainder] : $words;
        }

        return $units[$number];
    }
}
