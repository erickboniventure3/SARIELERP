@php
    $isPdf = $isPdf ?? false;
    $period = $payslip->item->run->period;
    $paymentDate = $payslip->item->run->status === 'Paid'
        ? ($payslip->item->run->updated_at ?? $payslip->generated_at)
        : $payslip->generated_at;
    $primary = $branding['primary_color'] ?: '#1f5f9e';
    $secondary = $branding['secondary_color'] ?: '#5d86bd';
@endphp

<style>
    @page {
        margin: {{ $isPdf ? '8mm 8mm' : '18mm 14mm' }};
        size: A4;
    }

    .payslip-preview-shell {
        overflow-x: auto;
        padding-bottom: 1rem;
    }

    .payroll-slip {
        background: #ffffff;
        color: #1f2937;
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: {{ $isPdf ? '10px' : '12px' }};
        line-height: {{ $isPdf ? '1.25' : '1.45' }};
        margin: 0 auto;
        max-width: 794px;
        min-height: {{ $isPdf ? 'auto' : '1123px' }};
        padding: {{ $isPdf ? '0' : '28px' }};
        position: relative;
    }

    .payroll-slip * {
        box-sizing: border-box;
    }

    .slip-border {
        border: 1px solid #d9e5f5;
        min-height: {{ $isPdf ? 'auto' : '1060px' }};
        padding: {{ $isPdf ? '12px' : '22px' }};
        position: relative;
    }

    .slip-topbar {
        background: {{ $primary }};
        height: {{ $isPdf ? '6px' : '9px' }};
        margin: {{ $isPdf ? '-12px -12px 10px' : '-22px -22px 18px' }};
    }

    .slip-header-table,
    .slip-grid-table,
    .amount-table,
    .summary-table,
    .approval-table {
        border-collapse: collapse;
        width: 100%;
    }

    .slip-logo-cell {
        vertical-align: top;
        width: 92px;
    }

    .slip-logo {
        max-height: 70px;
        max-width: {{ $isPdf ? '66px' : '82px' }};
    }

    .slip-logo-fallback {
        background: {{ $primary }};
        color: #fff;
        display: inline-block;
        font-size: 26px;
        font-weight: 700;
        height: 64px;
        line-height: 64px;
        text-align: center;
        width: 64px;
    }

    .org-name {
        color: #0f2d4d;
        font-size: {{ $isPdf ? '16px' : '20px' }};
        font-weight: 800;
        margin: 0 0 {{ $isPdf ? '2px' : '4px' }};
        text-transform: uppercase;
    }

    .org-line {
        color: #5f6f85;
        font-size: {{ $isPdf ? '9px' : '10.5px' }};
    }

    .slip-title-cell {
        text-align: right;
        vertical-align: top;
        width: 230px;
    }

    .slip-title {
        color: {{ $primary }};
        font-size: {{ $isPdf ? '20px' : '24px' }};
        font-weight: 800;
        letter-spacing: .5px;
        margin: 0;
    }

    .slip-meta {
        color: #475569;
        margin-top: {{ $isPdf ? '4px' : '8px' }};
    }

    .section-title {
        background: {{ $primary }};
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .2px;
        margin: {{ $isPdf ? '10px 0 0' : '18px 0 0' }};
        padding: {{ $isPdf ? '4px 7px' : '7px 10px' }};
        text-transform: uppercase;
    }

    .slip-grid-table {
        border: 1px solid #d9e5f5;
        border-top: 0;
    }

    .slip-grid-table th,
    .slip-grid-table td {
        border-bottom: 1px solid #edf3fb;
        padding: {{ $isPdf ? '4px 6px' : '7px 9px' }};
        text-align: left;
        vertical-align: top;
        width: 25%;
    }

    .slip-grid-table th {
        background: #f5f9ff;
        color: #52657f;
        font-size: {{ $isPdf ? '8.5px' : '10px' }};
        font-weight: 700;
        text-transform: uppercase;
    }

    .amount-columns {
        margin-top: {{ $isPdf ? '8px' : '14px' }};
        table-layout: fixed;
        width: 100%;
    }

    .amount-column {
        box-sizing: border-box;
        vertical-align: top;
        width: 50%;
    }

    .amount-column:first-child {
        padding-right: {{ $isPdf ? '5px' : '8px' }};
    }

    .amount-column:last-child {
        padding-left: {{ $isPdf ? '5px' : '8px' }};
    }

    .amount-table {
        border: 1px solid #d9e5f5;
        table-layout: fixed;
        width: 100%;
    }

    .amount-table th:first-child,
    .amount-table td:first-child {
        width: 68%;
    }

    .amount-table th:last-child,
    .amount-table td:last-child {
        width: 32%;
    }

    .amount-table th {
        background: {{ $secondary }};
        color: #fff;
        font-size: {{ $isPdf ? '9px' : '11px' }};
        padding: {{ $isPdf ? '4px 6px' : '7px 9px' }};
        text-align: left;
    }

    .amount-table td {
        border-bottom: 1px solid #edf3fb;
        padding: {{ $isPdf ? '4px 6px' : '7px 9px' }};
    }

    .amount-table .amount {
        text-align: right;
        white-space: nowrap;
    }

    .amount-table .total-row td {
        background: #edf6ff;
        color: #0f2d4d;
        font-weight: 800;
    }

    .summary-panel {
        background: #f5f9ff;
        border: 1px solid #cfe0f5;
        margin-top: {{ $isPdf ? '9px' : '16px' }};
        padding: {{ $isPdf ? '7px' : '12px' }};
    }

    .summary-table td {
        padding: {{ $isPdf ? '3px 5px' : '5px 6px' }};
    }

    .summary-label {
        color: #52657f;
        font-weight: 700;
        width: 68%;
    }

    .summary-amount {
        font-weight: 800;
        text-align: right;
        white-space: nowrap;
    }

    .net-pay-row td {
        border-top: 2px solid {{ $primary }};
        color: {{ $primary }};
        font-size: {{ $isPdf ? '13px' : '16px' }};
        padding-top: {{ $isPdf ? '5px' : '8px' }};
    }

    .words {
        color: #334155;
        font-size: {{ $isPdf ? '9px' : '11px' }};
        margin-top: {{ $isPdf ? '4px' : '7px' }};
    }

    .approval-table {
        margin-top: {{ $isPdf ? '10px' : '20px' }};
    }

    .approval-table td {
        padding: {{ $isPdf ? '4px 6px' : '8px 9px' }};
        vertical-align: bottom;
        width: 25%;
    }

    .signature-line {
        border-top: 1px solid #94a3b8;
        color: #52657f;
        font-size: {{ $isPdf ? '8.5px' : '10px' }};
        padding-top: {{ $isPdf ? '4px' : '6px' }};
    }

    .signature-name {
        color: #0f172a;
        font-weight: 700;
        min-height: {{ $isPdf ? '14px' : '22px' }};
    }

    .stamp {
        max-height: {{ $isPdf ? '42px' : '70px' }};
        max-width: {{ $isPdf ? '100px' : '140px' }};
    }

    .footer-note {
        border-top: 1px solid #d9e5f5;
        color: #64748b;
        font-size: {{ $isPdf ? '8.5px' : '10px' }};
        margin-top: {{ $isPdf ? '10px' : '18px' }};
        padding-top: {{ $isPdf ? '6px' : '9px' }};
        text-align: center;
    }

    @if(! $isPdf)
    .corner-accent {
        border-bottom: 54px solid {{ $primary }};
        border-left: 54px solid transparent;
        bottom: 0;
        height: 0;
        position: absolute;
        right: 0;
        width: 0;
    }

    .corner-accent-soft {
        border-bottom: 34px solid #b7d3f1;
        border-left: 34px solid transparent;
        bottom: 0;
        height: 0;
        position: absolute;
        right: 0;
        width: 0;
    }

    @media screen and (max-width: 767px) {
        .payroll-slip {
            font-size: 11px;
            min-height: auto;
            padding: 12px;
            width: 100%;
        }

        .slip-border {
            min-height: auto;
            padding: 14px;
        }

        .slip-topbar {
            margin: -14px -14px 14px;
        }

        .slip-header-table,
        .slip-header-table tbody,
        .slip-header-table tr,
        .slip-header-table td,
        .amount-columns,
        .amount-columns tbody,
        .amount-columns tr,
        .amount-column {
            display: block;
            width: 100%;
        }

        .slip-title-cell {
            margin-top: 12px;
            text-align: left;
        }

        .amount-column {
            padding: 0 !important;
        }

        .amount-column + .amount-column {
            margin-top: 14px;
        }

        .slip-grid-table th,
        .slip-grid-table td {
            display: block;
            width: 100%;
        }

        .approval-table td {
            display: block;
            width: 100%;
        }
    }
    @endif

    @media print {
        .no-print,
        .main-sidebar,
        .main-header,
        .content-header,
        .main-footer {
            display: none !important;
        }

        .content-wrapper {
            background: #fff !important;
            margin-left: 0 !important;
        }

        .payroll-slip {
            box-shadow: none;
            max-width: none;
            min-height: auto;
            padding: 0;
        }
    }
</style>

<div class="payroll-slip">
    <div class="slip-border">
        <div class="slip-topbar"></div>

        <table class="slip-header-table">
            <tr>
                <td class="slip-logo-cell">
                    @if($branding['header_logo_data_uri'] || $branding['logo_data_uri'])
                        <img src="{{ $branding['header_logo_data_uri'] ?: $branding['logo_data_uri'] }}" alt="{{ $branding['name'] }} logo" class="slip-logo">
                    @else
                        <span class="slip-logo-fallback">{{ strtoupper(mb_substr($branding['name'], 0, 1)) }}</span>
                    @endif
                </td>
                <td>
                    <h2 class="org-name">{{ $branding['name'] }}</h2>
                    @foreach($branding['contact_lines'] as $line)
                        <div class="org-line">{{ $line }}</div>
                    @endforeach
                </td>
                <td class="slip-title-cell">
                    <h1 class="slip-title">PAYROLL SLIP</h1>
                    <div class="slip-meta">
                        <strong>Payroll Month:</strong> {{ $period?->period_start?->format('F Y') ?? '-' }}<br>
                        <strong>Payslip No:</strong> {{ $payslip->payslip_number }}
                    </div>
                </td>
            </tr>
        </table>

        <div class="section-title">Employee Information</div>
        <table class="slip-grid-table">
            <tr>
                <th>Employee Name</th>
                <td>{{ $payslip->employee->full_name }}</td>
                <th>Employee ID</th>
                <td>{{ $payslip->employee->employee_code }}</td>
            </tr>
            <tr>
                <th>Department</th>
                <td>{{ $payslip->employee->department->name ?? 'Unassigned' }}</td>
                <th>Position</th>
                <td>{{ $payslip->employee->position->title ?? 'Unassigned' }}</td>
            </tr>
            <tr>
                <th>Employment Type</th>
                <td>{{ $payslip->employee->employmentDetail->employment_type ?? '-' }}</td>
                <th>Pay Period</th>
                <td>
                    @if($period)
                        {{ $period->period_start->format('M d, Y') }} - {{ $period->period_end->format('M d, Y') }}
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <th>Payment Date</th>
                <td>{{ $paymentDate?->format('M d, Y') ?? '-' }}</td>
                <th>Bank Name</th>
                <td>{{ $salaryStructure?->bank_name ?? '-' }}</td>
            </tr>
            <tr>
                <th>Bank Account Number</th>
                <td>{{ $salaryStructure?->bank_account_number ?? '-' }}</td>
                <th>Run Status</th>
                <td>{{ $payslip->item->run->status }}</td>
            </tr>
        </table>

        <table class="amount-columns">
            <tr>
                <td class="amount-column">
                    <div class="section-title">Earnings</div>
                    <table class="amount-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th class="amount">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($earnings as $row)
                                <tr class="{{ $row['emphasis'] ? 'total-row' : '' }}">
                                    <td>{{ $row['label'] }}</td>
                                    <td class="amount">{{ number_format((float) $row['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
                <td class="amount-column">
                    <div class="section-title">Deductions</div>
                    <table class="amount-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th class="amount">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($deductions as $row)
                                <tr class="{{ $row['emphasis'] ? 'total-row' : '' }}">
                                    <td>{{ $row['label'] }}</td>
                                    <td class="amount">{{ number_format((float) $row['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <div class="section-title">Net Pay Summary</div>
        <div class="summary-panel">
            <table class="summary-table">
                <tr>
                    <td class="summary-label">Gross Pay</td>
                    <td class="summary-amount">{{ number_format((float) $payslip->item->gross_salary, 2) }}</td>
                </tr>
                <tr>
                    <td class="summary-label">Total Deductions</td>
                    <td class="summary-amount">{{ number_format((float) $payslip->item->total_deductions, 2) }}</td>
                </tr>
                <tr class="net-pay-row">
                    <td class="summary-label">Net Pay</td>
                    <td class="summary-amount">{{ number_format((float) $payslip->item->net_salary, 2) }}</td>
                </tr>
            </table>
            <div class="words"><strong>Amount in words:</strong> {{ $netPayWords }}</div>
        </div>

        <div class="section-title">Approval / Signature</div>
        <table class="approval-table">
            <tr>
                <td>
                    <div class="signature-name">{{ $approvals['prepared_by'] ?: '-' }}</div>
                    <div class="signature-line">Prepared by</div>
                </td>
                <td>
                    <div class="signature-name">{{ $approvals['reviewed_by'] ?: '-' }}</div>
                    <div class="signature-line">Reviewed by</div>
                </td>
                <td>
                    <div class="signature-name">{{ $approvals['approved_by'] ?: '-' }}</div>
                    <div class="signature-line">Approved by</div>
                </td>
                <td>
                    @if($branding['stamp_signature_data_uri'])
                        <img src="{{ $branding['stamp_signature_data_uri'] }}" alt="Authorized signature" class="stamp">
                    @else
                        <div class="signature-name">&nbsp;</div>
                    @endif
                    <div class="signature-line">Authorized signature</div>
                    <div class="org-line">Date: {{ $approvals['date']?->format('M d, Y') ?? '-' }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-note">
            {{ $branding['document_footer_text'] ?: 'This is a system-generated payslip from Sariel ERP.' }}<br>
            No signature is required if electronically approved.
        </div>

        @if(! $isPdf)
            <div class="corner-accent"></div>
            <div class="corner-accent-soft"></div>
        @endif
    </div>
</div>
