@extends('adminlte::page')

@section('title', 'Advance Request & Retirement')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Advance Request & Retirement</h1>
            <span class="text-muted">Staff advances, approvals, payments, and retirement tracking</span>
        </div>
        @can('advance.request')
            <button type="button" class="btn btn-success btn-sm mt-2 mt-sm-0" data-toggle="collapse" data-target="#advance-create-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="advance-create-panel">
                <i class="fas fa-plus mr-1"></i> New Advance Request
            </button>
        @endcan
    </div>
@stop

@section('content')
    @if(session('success'))
        <x-adminlte-alert theme="success" title="Done" dismissable>
            {{ session('success') }}
        </x-adminlte-alert>
    @endif

    @if($errors->any())
        <x-adminlte-alert theme="danger" title="Please review the advance form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <datalist id="advance-project-options">
        @foreach($projects as $project)
            <option value="{{ $project }}"></option>
        @endforeach
    </datalist>
    <datalist id="advance-activity-options">
        @foreach($activities as $activity)
            <option value="{{ $activity['name'] }}" label="{{ $activity['project'] ? $activity['project'].' project' : 'Activity' }}"></option>
        @endforeach
    </datalist>

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="{{ $summary['total'] }}" text="Requests" icon="fas fa-hand-holding-usd" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="{{ $summary['pending'] }}" text="Pending" icon="fas fa-hourglass-half" theme="warning"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="{{ $summary['approved'] }}" text="Approved / Paid" icon="fas fa-check-circle" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="{{ number_format((float) $summary['outstanding'], 2) }}" text="Outstanding" icon="fas fa-balance-scale" theme="danger"/>
        </div>
    </div>

    @can('advance.request')
    <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="advance-create-panel">
        <x-adminlte-card title="New Advance Request" icon="fas fa-file-invoice-dollar" theme="success">
            <form method="POST" action="{{ route('advance-retirement.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <x-adminlte-select name="employee_id" label="Employee" required>
                            <option value="">Select employee</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((int) old('employee_id') === $employee->id)>
                                    {{ $employee->full_name }} ({{ $employee->employee_code }})
                                </option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="purpose" label="Purpose" value="{{ old('purpose') }}" placeholder="Field travel, workshop facilitation, procurement..." required/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-select name="category" label="Category" required>
                            @foreach($advancePolicy->categories ?? [] as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="project" label="Project / Grant" list="advance-project-options" value="{{ old('project') }}" placeholder="Select or type project"/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="funding_source" label="Donor / Funding Source" value="{{ old('funding_source') }}" placeholder="UNICEF, USAID, Core funds..."/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="activity" label="Activity" list="advance-activity-options" value="{{ old('activity') }}" placeholder="Select or type activity"/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="budget_line" label="Budget Line" value="{{ old('budget_line') }}" placeholder="Travel, DSA, supplies..."/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="activity_location" label="Activity Location" value="{{ old('activity_location') }}" placeholder="District, venue, field site"/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="amount_requested" label="Fallback Total" type="number" min="1" step="0.01" max="{{ $advancePolicy->maximum_amount ?: '' }}" value="{{ old('amount_requested') }}" placeholder="Optional if item rows are used"/>
                    </div>
                    <div class="col-md-2">
                        <x-adminlte-input name="requested_date" label="Request Date" type="date" value="{{ old('requested_date', now()->toDateString()) }}" required/>
                    </div>
                    <div class="col-md-2">
                        <x-adminlte-input name="needed_by" label="Needed By" type="date" value="{{ old('needed_by') }}"/>
                    </div>
                    <div class="col-md-2">
                        <x-adminlte-input name="start_date" label="Start Date" type="date" value="{{ old('start_date') }}"/>
                    </div>
                    <div class="col-md-2">
                        <x-adminlte-input name="end_date" label="End Date" type="date" value="{{ old('end_date') }}"/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input-file name="supporting_documents[]" label="Supporting Documents" placeholder="Choose files" multiple/>
                    </div>
                    <div class="col-12">
                        <x-adminlte-textarea name="participants" label="Participants" rows="2" placeholder="Names, staff count, or participant group when activity-based">{{ old('participants') }}</x-adminlte-textarea>
                    </div>
                    <div class="col-12">
                        <x-adminlte-textarea name="notes" label="Notes" rows="3" placeholder="Describe the expected use and retirement documents">{{ old('notes') }}</x-adminlte-textarea>
                    </div>
                </div>

                @php
                    $requestItemRows = old('items', [[
                        'project' => old('project'),
                        'activity' => '',
                        'item_requested' => '',
                        'number_of_days' => '',
                        'location' => '',
                        'start_date' => '',
                        'end_date' => '',
                        'rate_amount' => '',
                        'quantity' => 1,
                        'notes' => '',
                    ]]);
                @endphp
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                    <h6 class="font-weight-bold mb-0">Requested Items</h6>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="add-request-item-row">
                        <i class="fas fa-plus mr-1"></i> Add Item
                    </button>
                </div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered mb-0" id="request-items-table">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th>Activity</th>
                                <th>Item Requested</th>
                                <th>Days</th>
                                <th>Location</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Rate</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="request-items-body" data-next-index="{{ count($requestItemRows) }}">
                            @foreach($requestItemRows as $row => $itemRow)
                                <tr>
                                    <td><input name="items[{{ $row }}][project]" list="advance-project-options" class="form-control form-control-sm" value="{{ $itemRow['project'] ?? '' }}" placeholder="Select or type project"></td>
                                    <td><input name="items[{{ $row }}][activity]" list="advance-activity-options" class="form-control form-control-sm" value="{{ $itemRow['activity'] ?? '' }}" placeholder="Select or type activity"></td>
                                    <td><input name="items[{{ $row }}][item_requested]" class="form-control form-control-sm" value="{{ $itemRow['item_requested'] ?? '' }}" placeholder="Transport, meals, supplies"></td>
                                    <td><input name="items[{{ $row }}][number_of_days]" type="number" min="1" class="form-control form-control-sm request-item-days" value="{{ $itemRow['number_of_days'] ?? '' }}"></td>
                                    <td><input name="items[{{ $row }}][location]" class="form-control form-control-sm" value="{{ $itemRow['location'] ?? '' }}" placeholder="Location"></td>
                                    <td><input name="items[{{ $row }}][start_date]" type="date" class="form-control form-control-sm" value="{{ $itemRow['start_date'] ?? '' }}"></td>
                                    <td><input name="items[{{ $row }}][end_date]" type="date" class="form-control form-control-sm" value="{{ $itemRow['end_date'] ?? '' }}"></td>
                                    <td><input name="items[{{ $row }}][rate_amount]" type="number" min="0" step="0.01" class="form-control form-control-sm request-item-rate" value="{{ $itemRow['rate_amount'] ?? '' }}"></td>
                                    <td><input name="items[{{ $row }}][quantity]" type="number" min="1" class="form-control form-control-sm request-item-quantity" value="{{ $itemRow['quantity'] ?? 1 }}"></td>
                                    <td><input type="text" class="form-control form-control-sm request-item-total" value="0.00" readonly></td>
                                    <td><button type="button" class="btn btn-xs btn-outline-danger remove-request-item-row"><i class="fas fa-trash"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">
                    <i class="fas fa-save mr-1"></i> Save Draft
                </button>
                <button type="submit" name="submit_action" value="submit" class="btn btn-success">
                    <i class="fas fa-paper-plane mr-1"></i> Submit Request
                </button>
            </form>
        </x-adminlte-card>
    </div>
    @endcan

    <x-adminlte-card title="Ageing & Retirement Report" icon="fas fa-chart-bar" theme="warning">
        <div class="row">
            <div class="col-lg-3 col-6">
                <x-adminlte-info-box title="{{ $ageingReport['overdue'] }}" text="Overdue Retirements" icon="fas fa-exclamation-triangle" theme="danger"/>
            </div>
            <div class="col-lg-3 col-6">
                <x-adminlte-info-box title="{{ $ageingReport['due_soon'] }}" text="Due in 7 Days" icon="fas fa-calendar-day" theme="warning"/>
            </div>
            <div class="col-lg-3 col-6">
                <x-adminlte-info-box title="{{ $ageingReport['partial'] }}" text="Partially Retired" icon="fas fa-receipt" theme="info"/>
            </div>
            <div class="col-lg-3 col-6">
                <x-adminlte-info-box title="{{ number_format((float) $ageingReport['outstanding_total'], 2) }}" text="Open Balance" icon="fas fa-balance-scale" theme="primary"/>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-4">
                <h6 class="font-weight-bold">Overdue Follow-up</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Request</th>
                                <th>Employee</th>
                                <th>Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ageingReport['overdue_items'] as $item)
                                <tr>
                                    <td>{{ $item->request_number }}</td>
                                    <td>{{ $item->employee->full_name ?? 'Unknown employee' }}</td>
                                    <td><span class="badge badge-danger">{{ $item->retirement_due_date->format('M d, Y') }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">No overdue retirements.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-4">
                <h6 class="font-weight-bold">Outstanding by Employee</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th class="text-right">Items</th>
                                <th class="text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ageingReport['by_employee'] as $row)
                                <tr>
                                    <td>{{ $row->full_name }}</td>
                                    <td class="text-right">{{ $row->count }}</td>
                                    <td class="text-right">{{ number_format((float) $row->outstanding, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">No outstanding employee balances.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-4">
                <h6 class="font-weight-bold">Outstanding by Project</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th class="text-right">Items</th>
                                <th class="text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ageingReport['by_project'] as $row)
                                <tr>
                                    <td>{{ $row->project_name }}</td>
                                    <td class="text-right">{{ $row->count }}</td>
                                    <td class="text-right">{{ number_format((float) $row->outstanding, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">No outstanding project balances.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-adminlte-card>

    <x-adminlte-card id="advance-reports" title="Advance Reports" icon="fas fa-chart-line" theme="info">
        <div class="row">
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['pending_requests'] }}" text="Pending Requests" icon="fas fa-hourglass-half" theme="warning"/></div>
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['approved_advances'] }}" text="Approved" icon="fas fa-user-check" theme="success"/></div>
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['paid_advances'] }}" text="Paid" icon="fas fa-money-bill-wave" theme="info"/></div>
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['unretired_advances'] }}" text="Unretired" icon="fas fa-receipt" theme="danger"/></div>
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['overdue_retirements'] }}" text="Overdue Retirements" icon="fas fa-exclamation-triangle" theme="danger"/></div>
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['retired_advances'] }}" text="Retired" icon="fas fa-check-double" theme="primary"/></div>
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['refunds_pending'] }}" text="Refunds Pending" icon="fas fa-undo" theme="warning"/></div>
            <div class="col-lg-3 col-6"><x-adminlte-info-box title="{{ $advanceReport['reimbursements_pending'] }}" text="Reimbursements Pending" icon="fas fa-hand-holding-usd" theme="info"/></div>
        </div>

        <div class="row">
            @foreach([
                'by_project' => 'Advances by Project',
                'by_staff' => 'Advances by Staff',
                'by_donor' => 'Advances by Donor',
                'by_budget_line' => 'Advances by Budget Line',
            ] as $reportKey => $reportTitle)
                <div class="col-lg-6 mb-3">
                    <h6 class="font-weight-bold">{{ $reportTitle }}</h6>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th class="text-right">Count</th>
                                    <th class="text-right">Requested</th>
                                    <th class="text-right">Approved</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($advanceReport[$reportKey] as $row)
                                    <tr>
                                        <td>{{ $row->label }}</td>
                                        <td class="text-right">{{ $row->count }}</td>
                                        <td class="text-right">{{ number_format((float) $row->requested, 2) }}</td>
                                        <td class="text-right">{{ number_format((float) $row->approved, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted">No report data yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </x-adminlte-card>

    <x-adminlte-card title="Advance Register" icon="fas fa-list" theme="primary">
        <div class="d-flex flex-wrap mb-3">
            @foreach($workflowQueues as $key => $queue)
                @php
                    $isActiveQueue = $key === 'all'
                        ? blank($selectedQueue) || $selectedQueue === 'all'
                        : $selectedQueue === $key;
                    $queueParams = array_filter([
                        'queue' => $key === 'all' ? null : $key,
                        'employee_id' => $selectedEmployeeId ?: null,
                        'project' => $selectedProject ?: null,
                    ], fn ($value) => filled($value));
                @endphp
                <a href="{{ route('advance-retirement.index', $queueParams) }}" class="btn btn-sm {{ $isActiveQueue && blank($selectedStatus) ? 'btn-'.$queue['theme'] : 'btn-outline-'.$queue['theme'] }} mr-2 mb-2">
                    <i class="{{ $queue['icon'] }} mr-1"></i> {{ $queue['label'] }}
                    <span class="badge badge-light ml-1">{{ $queue['count'] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('advance-retirement.index') }}" class="mb-3">
            @if(filled($selectedQueue) && $selectedQueue !== 'all')
                <input type="hidden" name="queue" value="{{ $selectedQueue }}">
            @endif
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="employee_id" igroup-size="sm">
                        <option value="">All employees</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" @selected($selectedEmployeeId === $employee->id)>{{ $employee->full_name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="status" igroup-size="sm">
                        <option value="">All statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="project" igroup-size="sm">
                        <option value="">All projects</option>
                        @foreach($projects as $project)
                            <option value="{{ $project }}" @selected($selectedProject === $project)>{{ $project }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                        <i class="fas fa-filter mr-1"></i> Filter
                    </button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Employee</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th class="text-right">Requested</th>
                        <th class="text-right">Approved</th>
                        <th class="text-right">Balance</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($advances as $advance)
                        @php
                            $actions = $advanceActions[$advance->id] ?? ['canApprove' => false];
                            $badge = match ($advance->status) {
                                'Approved', 'Paid' => 'success',
                                'Finance Review', 'Supervisor Recommended' => 'warning',
                                'Retired' => 'primary',
                                'Partially Retired' => 'warning',
                                'Correction Required' => 'secondary',
                                'Rejected' => 'danger',
                                default => 'info',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $advance->request_number }}</strong>
                                <div class="text-muted small">{{ $advance->requested_date->format('M d, Y') }}</div>
                            </td>
                            <td>
                                {{ $advance->employee->full_name ?? 'Unknown employee' }}
                                <div class="text-muted small">{{ $advance->employee->employee_code ?? '' }}</div>
                            </td>
                            <td>
                                {{ $advance->purpose }}
                                @if($advance->category)
                                    <span class="badge badge-light">{{ $advance->category }}</span>
                                @endif
                                @if($advance->project)
                                    <div class="text-muted small">{{ $advance->project }}</div>
                                @endif
                                @if($advance->funding_source || $advance->budget_line)
                                    <div class="text-muted small">{{ $advance->funding_source ?? 'No source' }} · {{ $advance->budget_line ?? 'No budget line' }}</div>
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $badge }}">{{ $advance->status }}</span></td>
                            <td class="text-right">{{ number_format((float) $advance->amount_requested, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $advance->amount_approved, 2) }}</td>
                            <td class="text-right">{{ number_format($advance->balanceDue(), 2) }}</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#advance-{{ $advance->id }}">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                @if(in_array($advance->status, ['Submitted', 'Finance Review', 'Supervisor Recommended'], true))
                                    @if($actions['canApprove'])
                                    <button type="button" class="btn btn-xs btn-outline-success" data-toggle="modal" data-target="#advance-approve-{{ $advance->id }}">
                                        <i class="fas fa-user-check"></i> Supervisor Approve
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" data-toggle="modal" data-target="#advance-return-{{ $advance->id }}">
                                        <i class="fas fa-reply"></i> Return
                                    </button>
                                    @endif
                                @endif
                                @if(in_array($advance->status, ['Draft', 'Submitted', 'Finance Review', 'Supervisor Recommended', 'Correction Required'], true))
                                    @if($actions['canApprove'])
                                        <form method="POST" action="{{ route('advance-retirement.reject', $advance) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                @if($advance->status === 'Approved')
                                    @can('advance.pay')
                                    <button type="button" class="btn btn-xs btn-outline-info" data-toggle="modal" data-target="#advance-paid-{{ $advance->id }}">
                                        <i class="fas fa-money-bill-wave"></i> Mark Paid
                                    </button>
                                    @endcan
                                @endif
                                @if(in_array($advance->status, ['Paid', 'Partially Retired'], true))
                                    @can('advance.retire')
                                    <button type="button" class="btn btn-xs btn-outline-warning" data-toggle="modal" data-target="#advance-retire-{{ $advance->id }}">
                                        <i class="fas fa-receipt"></i> Retire
                                    </button>
                                    @endcan
                                @endif
                                @if($advance->refundDue() > 0)
                                    @can('advance.pay')
                                    <button type="button" class="btn btn-xs btn-outline-warning" data-toggle="modal" data-target="#advance-refund-{{ $advance->id }}">
                                        <i class="fas fa-undo"></i> Refund
                                    </button>
                                    @endcan
                                @endif
                                @if($advance->reimbursementDue() > 0)
                                    @can('advance.pay')
                                    <button type="button" class="btn btn-xs btn-outline-info" data-toggle="modal" data-target="#advance-reimbursement-{{ $advance->id }}">
                                        <i class="fas fa-hand-holding-usd"></i> Reimburse
                                    </button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No advance requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($advances->hasPages())
            <div class="mt-3">
                {{ $advances->links() }}
            </div>
        @endif
    </x-adminlte-card>

    @foreach($advances as $advance)
        <x-adminlte-modal id="advance-{{ $advance->id }}" title="{{ $advance->request_number }}" theme="primary" icon="fas fa-hand-holding-usd">
            <dl class="row mb-0">
                <dt class="col-sm-4">Employee</dt><dd class="col-sm-8">{{ $advance->employee->full_name ?? 'Unknown employee' }}</dd>
                <dt class="col-sm-4">Purpose</dt><dd class="col-sm-8">{{ $advance->purpose }}</dd>
                <dt class="col-sm-4">Category</dt><dd class="col-sm-8">{{ $advance->category ?? '-' }}</dd>
                <dt class="col-sm-4">Project</dt><dd class="col-sm-8">{{ $advance->project ?? '-' }}</dd>
                <dt class="col-sm-4">Donor / Source</dt><dd class="col-sm-8">{{ $advance->funding_source ?? '-' }}</dd>
                <dt class="col-sm-4">Activity</dt><dd class="col-sm-8">{{ $advance->activity ?? '-' }}</dd>
                <dt class="col-sm-4">Budget Line</dt><dd class="col-sm-8">{{ $advance->budget_line ?? '-' }}</dd>
                <dt class="col-sm-4">Location</dt><dd class="col-sm-8">{{ $advance->activity_location ?? '-' }}</dd>
                <dt class="col-sm-4">Activity Dates</dt><dd class="col-sm-8">{{ $advance->start_date?->format('M d, Y') ?? '-' }} @if($advance->end_date) to {{ $advance->end_date->format('M d, Y') }} @endif</dd>
                <dt class="col-sm-4">Participants</dt><dd class="col-sm-8">{{ $advance->participants ?? '-' }}</dd>
                <dt class="col-sm-4">Requested</dt><dd class="col-sm-8">{{ number_format((float) $advance->amount_requested, 2) }} {{ $advance->currency }}</dd>
                <dt class="col-sm-4">Budget Available</dt><dd class="col-sm-8">{{ $advance->budget_available !== null ? number_format((float) $advance->budget_available, 2).' '.$advance->currency : '-' }}</dd>
                <dt class="col-sm-4">Approved</dt><dd class="col-sm-8">{{ number_format((float) $advance->amount_approved, 2) }} {{ $advance->currency }}</dd>
                <dt class="col-sm-4">Retired</dt><dd class="col-sm-8">{{ number_format((float) $advance->amount_retired, 2) }} {{ $advance->currency }}</dd>
                <dt class="col-sm-4">Unused Balance</dt><dd class="col-sm-8">{{ number_format((float) $advance->unused_balance, 2) }} {{ $advance->currency }}</dd>
                <dt class="col-sm-4">Overspent</dt><dd class="col-sm-8">{{ number_format((float) $advance->amount_overspent, 2) }} {{ $advance->currency }}</dd>
                <dt class="col-sm-4">Refund Due</dt><dd class="col-sm-8">{{ number_format($advance->refundDue(), 2) }} {{ $advance->currency }} @if($advance->refund_reference)<div class="small">Ref: {{ $advance->refund_reference }}</div>@endif</dd>
                <dt class="col-sm-4">Reimbursement Due</dt><dd class="col-sm-8">{{ number_format($advance->reimbursementDue(), 2) }} {{ $advance->currency }} @if($advance->reimbursement_reference)<div class="small">Ref: {{ $advance->reimbursement_reference }}</div>@endif</dd>
                <dt class="col-sm-4">Retirement Closed</dt><dd class="col-sm-8">{{ $advance->retirement_closed_at?->format('M d, Y') ?? '-' }}</dd>
                <dt class="col-sm-4">Retirement Due</dt><dd class="col-sm-8">{{ $advance->retirement_due_date?->format('M d, Y') ?? '-' }}</dd>
                <dt class="col-sm-4">Requested By</dt><dd class="col-sm-8">{{ $advance->requester->name ?? '-' }} @if($advance->requested_signed_at)<span class="text-muted small">signed {{ $advance->requested_signed_at->format('M d, Y') }}</span>@endif</dd>
                <dt class="col-sm-4">Supervisor Approval</dt><dd class="col-sm-8">{{ $advance->approver?->name ?? $advance->supervisorReviewer?->name ?? '-' }} @if($advance->approved_at ?? $advance->supervisor_reviewed_at)<span class="text-muted small">signed {{ ($advance->approved_at ?? $advance->supervisor_reviewed_at)->format('M d, Y') }}</span>@endif</dd>
                <dt class="col-sm-4">Supervisor Comment</dt><dd class="col-sm-8">{{ $advance->supervisor_comment ?? '-' }}</dd>
                <dt class="col-sm-4">Returned For Correction</dt><dd class="col-sm-8">{{ $advance->return_comment ?? '-' }} @if($advance->returned_at)<span class="text-muted small">({{ $advance->returned_at->format('M d, Y') }} by {{ $advance->returner->name ?? 'User' }})</span>@endif</dd>
                <dt class="col-sm-4">Payment</dt><dd class="col-sm-8">{{ $advance->payment_method ?? '-' }} @if($advance->payment_date)<span class="text-muted small">on {{ $advance->payment_date->format('M d, Y') }}</span>@endif @if($advance->payment_reference)<div class="small">Ref: {{ $advance->payment_reference }}</div>@endif</dd>
                <dt class="col-sm-4">Payment Proof</dt><dd class="col-sm-8">@if($advance->paymentProof)<a href="{{ route('advance-retirement.documents.download', $advance->paymentProof) }}">{{ $advance->paymentProof->title }}</a>@else - @endif</dd>
                <dt class="col-sm-4">Notes</dt><dd class="col-sm-8">{{ $advance->notes ?? '-' }}</dd>
                <dt class="col-sm-4">Retirement Notes</dt><dd class="col-sm-8">{{ $advance->retirement_notes ?? '-' }}</dd>
            </dl>

            @php
                $historyEvents = [
                    [
                        'label' => 'Request created',
                        'person' => $advance->requester?->name ?? $advance->requested_by_signature ?? 'Requester',
                        'date' => $advance->requested_signed_at ?? $advance->created_at,
                        'note' => $advance->purpose,
                        'theme' => 'info',
                        'icon' => 'fas fa-file-invoice-dollar',
                    ],
                    [
                        'label' => 'Submitted',
                        'person' => $advance->requester?->name ?? $advance->requested_by_signature ?? 'Requester',
                        'date' => $advance->submitted_at,
                        'note' => 'Submitted for supervisor review',
                        'theme' => 'primary',
                        'icon' => 'fas fa-paper-plane',
                    ],
                    [
                        'label' => 'Supervisor review',
                        'person' => $advance->supervisorReviewer?->name ?? $advance->supervisor_signature,
                        'date' => $advance->supervisor_reviewed_at,
                        'note' => $advance->supervisor_comment,
                        'theme' => 'success',
                        'icon' => 'fas fa-user-check',
                    ],
                    [
                        'label' => 'Returned for correction',
                        'person' => $advance->returner?->name ?? 'Reviewer',
                        'date' => $advance->returned_at,
                        'note' => $advance->return_comment,
                        'theme' => 'secondary',
                        'icon' => 'fas fa-reply',
                    ],
                    [
                        'label' => 'Supervisor approved',
                        'person' => $advance->approver?->name ?? $advance->supervisorReviewer?->name ?? $advance->approved_by_signature,
                        'date' => $advance->approved_at,
                        'note' => $advance->amount_approved > 0 ? 'Approved '.number_format((float) $advance->amount_approved, 2).' '.$advance->currency : null,
                        'theme' => 'success',
                        'icon' => 'fas fa-check-circle',
                    ],
                    [
                        'label' => 'Paid',
                        'person' => $advance->approver?->name ?? 'Finance',
                        'date' => $advance->paid_at,
                        'note' => trim(($advance->payment_method ?? '').' '.($advance->payment_reference ? 'Ref: '.$advance->payment_reference : '')),
                        'theme' => 'info',
                        'icon' => 'fas fa-money-bill-wave',
                    ],
                    [
                        'label' => 'Retirement submitted',
                        'person' => 'Finance',
                        'date' => $advance->retired_at ?? ($advance->retirementItems->isNotEmpty() ? $advance->retirementItems->max('created_at') : null),
                        'note' => $advance->retirement_notes,
                        'theme' => 'dark',
                        'icon' => 'fas fa-receipt',
                    ],
                    [
                        'label' => 'Refund received',
                        'person' => 'Finance',
                        'date' => $advance->refund_received_at,
                        'note' => $advance->refund_amount > 0 ? number_format((float) $advance->refund_amount, 2).' '.$advance->currency.' '.$advance->refund_reference : null,
                        'theme' => 'warning',
                        'icon' => 'fas fa-undo',
                    ],
                    [
                        'label' => 'Reimbursement paid',
                        'person' => 'Finance',
                        'date' => $advance->reimbursement_paid_at,
                        'note' => $advance->reimbursement_amount > 0 ? number_format((float) $advance->reimbursement_amount, 2).' '.$advance->currency.' '.$advance->reimbursement_reference : null,
                        'theme' => 'info',
                        'icon' => 'fas fa-hand-holding-usd',
                    ],
                    [
                        'label' => 'Retirement closed',
                        'person' => $advance->retirementCloser?->name ?? 'Finance',
                        'date' => $advance->retirement_closed_at,
                        'note' => 'No refund or reimbursement remains open',
                        'theme' => 'success',
                        'icon' => 'fas fa-lock',
                    ],
                ];
            @endphp

            <hr>
            <h6 class="font-weight-bold">Approval & Payment History</h6>
            <div class="list-group mb-3">
                @foreach($historyEvents as $event)
                    @if($event['date'])
                        <div class="list-group-item">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="badge badge-{{ $event['theme'] }} mr-2"><i class="{{ $event['icon'] }}"></i></span>
                                    <strong>{{ $event['label'] }}</strong>
                                    @if($event['person'])
                                        <span class="text-muted small">by {{ $event['person'] }}</span>
                                    @endif
                                    @if($event['note'])
                                        <div class="text-muted small mt-1">{{ $event['note'] }}</div>
                                    @endif
                                </div>
                                <span class="text-muted small text-nowrap">{{ $event['date']->format('M d, Y H:i') }}</span>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <h6 class="font-weight-bold">System Audit Trail</h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>When</th>
                            <th>Metadata</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($auditTrail->get($advance->id) ?? collect())->take(6) as $audit)
                            <tr>
                                <td>{{ str_replace('advance.', '', $audit->action) }}</td>
                                <td>{{ $audit->created_at->format('M d, H:i') }}</td>
                                <td class="small text-muted">
                                    @foreach(($audit->metadata ?? []) as $key => $value)
                                        @if(is_scalar($value) || is_null($value))
                                            <span class="mr-2">{{ str_replace('_', ' ', $key) }}: {{ $value ?? '-' }}</span>
                                        @endif
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted">No audit events recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <hr>
            <h6 class="font-weight-bold">Requested Items</h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Activity</th>
                            <th>Item</th>
                            <th class="text-right">Days / Qty</th>
                            <th class="text-right">Rate</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($advance->items as $item)
                            <tr>
                                <td>{{ $item->project ?? '-' }}</td>
                                <td>{{ $item->activity ?? '-' }}</td>
                                <td>
                                    <strong>{{ $item->item_requested }}</strong>
                                    @if($item->location)<div class="text-muted small">{{ $item->location }}</div>@endif
                                </td>
                                <td class="text-right">{{ $item->number_of_days ?: $item->quantity }}</td>
                                <td class="text-right">{{ number_format((float) $item->rate_amount, 2) }}</td>
                                <td class="text-right">{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No item rows were captured for this request.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <h6 class="font-weight-bold">Retirement Items</h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Project</th>
                            <th>Activity</th>
                            <th>Supporting Document</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($advance->retirementItems as $retirementItem)
                            <tr>
                                <td>
                                    <strong>{{ $retirementItem->item_description }}</strong>
                                    @if($retirementItem->notes)<div class="text-muted small">{{ $retirementItem->notes }}</div>@endif
                                </td>
                                <td>{{ $retirementItem->project ?? '-' }}</td>
                                <td>{{ $retirementItem->activity ?? '-' }}</td>
                                <td>
                                    @if($retirementItem->document)
                                        <a href="{{ route('advance-retirement.documents.download', $retirementItem->document) }}">{{ $retirementItem->document->title }}</a>
                                    @else
                                        <span class="text-muted">No document linked</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format((float) $retirementItem->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No retirement items recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <hr>
            <h6 class="font-weight-bold">Supporting Documents</h6>
            @forelse($advance->documents as $document)
                <div class="d-flex align-items-center justify-content-between border rounded p-2 mb-2">
                    <div>
                        <strong>{{ $document->title }}</strong>
                        <div class="text-muted small">
                            {{ $document->document_type }} · {{ number_format($document->file_size / 1024, 1) }} KB
                            @if($document->uploader)
                                · Uploaded by {{ $document->uploader->name }}
                            @endif
                        </div>
                    </div>
                    <div class="text-nowrap">
                        <a href="{{ route('advance-retirement.documents.download', $document) }}" class="btn btn-xs btn-outline-primary">
                            <i class="fas fa-download"></i>
                        </a>
                        <form method="POST" action="{{ route('advance-retirement.documents.destroy', $document) }}" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-muted mb-3">No supporting documents uploaded yet.</div>
            @endforelse

            <form method="POST" action="{{ route('advance-retirement.documents.store', $advance) }}" enctype="multipart/form-data" class="border rounded p-3 mt-3">
                @csrf
                <div class="row">
                    <div class="col-md-4">
                        <x-adminlte-select name="document_type" label="Document Type" required>
                            @foreach($documentTypes as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="title" label="Title" placeholder="Receipt batch, invoice, voucher..." required/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input-file name="document_file" label="File" placeholder="Choose file" required/>
                    </div>
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-upload mr-1"></i> Upload Document
                </button>
            </form>
        </x-adminlte-modal>

        <x-adminlte-modal id="advance-approve-{{ $advance->id }}" title="Supervisor Approval {{ $advance->request_number }}" theme="success" icon="fas fa-user-check">
            <form id="advance-approve-form-{{ $advance->id }}" method="POST" action="{{ route('advance-retirement.approve', $advance) }}">
                @csrf
                <x-adminlte-input name="amount_approved" label="Approved Amount" type="number" min="1" max="{{ $advance->amount_requested }}" step="0.01" value="{{ old('amount_approved', $advance->amount_requested) }}" required/>
                <x-adminlte-input name="budget_available" label="Budget Available" type="number" min="0" step="0.01" value="{{ old('budget_available', $advance->budget_available) }}" placeholder="Optional budget balance note"/>
                <x-adminlte-input name="retirement_due_date" label="Retirement Due Date" type="date" value="{{ old('retirement_due_date', now()->addDays(14)->toDateString()) }}"/>
                <x-adminlte-textarea name="supervisor_comment" label="Supervisor Comment" rows="3">{{ old('supervisor_comment', $advance->supervisor_comment) }}</x-adminlte-textarea>
                <x-slot name="footerSlot">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="advance-approve-form-{{ $advance->id }}" class="btn btn-success">Approve</button>
                </x-slot>
            </form>
        </x-adminlte-modal>

        <x-adminlte-modal id="advance-return-{{ $advance->id }}" title="Return {{ $advance->request_number }} For Correction" theme="secondary" icon="fas fa-reply">
            <form id="advance-return-form-{{ $advance->id }}" method="POST" action="{{ route('advance-retirement.return-correction', $advance) }}">
                @csrf
                <x-adminlte-textarea name="return_comment" label="Correction Comment" rows="3" placeholder="Explain what the requester should fix..." required>{{ old('return_comment', $advance->return_comment) }}</x-adminlte-textarea>
                <x-slot name="footerSlot">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="advance-return-form-{{ $advance->id }}" class="btn btn-secondary">Return For Correction</button>
                </x-slot>
            </form>
        </x-adminlte-modal>

        <x-adminlte-modal id="advance-paid-{{ $advance->id }}" title="Mark {{ $advance->request_number }} Paid" theme="info" icon="fas fa-money-bill-wave">
            <form id="advance-paid-form-{{ $advance->id }}" method="POST" action="{{ route('advance-retirement.mark-paid', $advance) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <x-adminlte-input name="payment_date" label="Payment Date" type="date" value="{{ old('payment_date', now()->toDateString()) }}"/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-select name="payment_method" label="Payment Method">
                            <option value="">Select method</option>
                            @foreach($paymentMethods as $method)
                                <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="payment_reference" label="Payment Reference" value="{{ old('payment_reference') }}" placeholder="Voucher, cheque, mobile money, bank ref"/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input-file name="payment_proof" label="Payment Proof" placeholder="Choose proof file"/>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="advance-paid-form-{{ $advance->id }}" class="btn btn-info">Mark Paid</button>
                </x-slot>
            </form>
        </x-adminlte-modal>

        <x-adminlte-modal id="advance-refund-{{ $advance->id }}" title="Record Refund {{ $advance->request_number }}" theme="warning" icon="fas fa-undo">
            <form id="advance-refund-form-{{ $advance->id }}" method="POST" action="{{ route('advance-retirement.refund', $advance) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <x-adminlte-input name="refund_amount" label="Refund Amount" type="number" min="0.01" max="{{ $advance->refundDue() }}" step="0.01" value="{{ old('refund_amount', $advance->refundDue()) }}" required/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="refund_received_at" label="Date Received" type="date" value="{{ old('refund_received_at', now()->toDateString()) }}"/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="refund_reference" label="Receipt / Reference" value="{{ old('refund_reference') }}" placeholder="Cash receipt, bank slip, mobile money ref"/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input-file name="refund_receipt" label="Refund Receipt" placeholder="Choose receipt file"/>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="advance-refund-form-{{ $advance->id }}" class="btn btn-warning">Record Refund</button>
                </x-slot>
            </form>
        </x-adminlte-modal>

        <x-adminlte-modal id="advance-reimbursement-{{ $advance->id }}" title="Record Reimbursement {{ $advance->request_number }}" theme="info" icon="fas fa-hand-holding-usd">
            <form id="advance-reimbursement-form-{{ $advance->id }}" method="POST" action="{{ route('advance-retirement.reimbursement', $advance) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <x-adminlte-input name="reimbursement_amount" label="Reimbursement Amount" type="number" min="0.01" max="{{ $advance->reimbursementDue() }}" step="0.01" value="{{ old('reimbursement_amount', $advance->reimbursementDue()) }}" required/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="reimbursement_paid_at" label="Date Paid" type="date" value="{{ old('reimbursement_paid_at', now()->toDateString()) }}"/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="reimbursement_reference" label="Payment Reference" value="{{ old('reimbursement_reference') }}" placeholder="Voucher, bank ref, mobile money ref"/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input-file name="reimbursement_proof" label="Payment Proof" placeholder="Choose proof file"/>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="advance-reimbursement-form-{{ $advance->id }}" class="btn btn-info">Record Reimbursement</button>
                </x-slot>
            </form>
        </x-adminlte-modal>

        <x-adminlte-modal id="advance-retire-{{ $advance->id }}" title="Retire {{ $advance->request_number }}" theme="warning" icon="fas fa-receipt">
            <form id="advance-retire-form-{{ $advance->id }}" method="POST" action="{{ route('advance-retirement.retire', $advance) }}" enctype="multipart/form-data">
                @csrf
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="text-muted small">Approved</div>
                        <strong>{{ number_format((float) $advance->amount_approved, 2) }} {{ $advance->currency }}</strong>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Already Retired</div>
                        <strong>{{ number_format((float) $advance->amount_retired, 2) }} {{ $advance->currency }}</strong>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Open Balance</div>
                        <strong>{{ number_format($advance->balanceDue(), 2) }} {{ $advance->currency }}</strong>
                    </div>
                    <div class="col-md-4 mt-2">
                        <div class="text-muted small">Unused Balance</div>
                        <strong>{{ number_format((float) $advance->unused_balance, 2) }} {{ $advance->currency }}</strong>
                    </div>
                    <div class="col-md-4 mt-2">
                        <div class="text-muted small">Overspent</div>
                        <strong>{{ number_format((float) $advance->amount_overspent, 2) }} {{ $advance->currency }}</strong>
                    </div>
                </div>

                <h6 class="font-weight-bold">Requested Items</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered mb-0">
                        <thead><tr><th>Item</th><th>Project</th><th>Activity</th><th class="text-right">Requested</th></tr></thead>
                        <tbody>
                            @forelse($advance->items as $item)
                                <tr>
                                    <td>{{ $item->item_requested }}</td>
                                    <td>{{ $item->project ?? '-' }}</td>
                                    <td>{{ $item->activity ?? '-' }}</td>
                                    <td class="text-right">{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">No detailed request items were captured.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                    <h6 class="font-weight-bold mb-0">Retirement Items & Supporting Documents</h6>
                    <button type="button" class="btn btn-outline-primary btn-sm add-retirement-item-row" data-target="#retirement-items-body-{{ $advance->id }}">
                        <i class="fas fa-plus mr-1"></i> Add Item
                    </button>
                </div>
                <div class="alert alert-light border small">
                    Required evidence may include receipts, attendance sheet, activity report, payment sheet, photos, procurement documents, and signed participant list.
                </div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered mb-0">
                        <thead>
                            <tr>
                                <th>Retired Item</th>
                                <th>Project</th>
                                <th>Activity</th>
                                <th>Amount</th>
                                <th>Document Type</th>
                                <th>Document Title</th>
                                <th>Supporting File</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="retirement-items-body-{{ $advance->id }}" data-next-index="1">
                            <tr>
                                <td><input name="retirement_items[0][item_description]" class="form-control form-control-sm" placeholder="Transport receipt, meals, venue..." required></td>
                                <td><input name="retirement_items[0][project]" list="advance-project-options" class="form-control form-control-sm" value="{{ $advance->project }}" placeholder="Select or type project"></td>
                                <td><input name="retirement_items[0][activity]" list="advance-activity-options" class="form-control form-control-sm" placeholder="Select or type activity"></td>
                                <td><input name="retirement_items[0][amount]" type="number" min="0" step="0.01" class="form-control form-control-sm retirement-item-amount" placeholder="0.00" required></td>
                                <td>
                                    <select name="retirement_items[0][document_type]" class="form-control form-control-sm">
                                        @foreach($documentTypes as $type)
                                            <option value="{{ $type }}" @selected($type === 'Receipt')>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input name="retirement_items[0][document_title]" class="form-control form-control-sm" placeholder="Document title"></td>
                                <td><input name="retirement_items[0][document_file]" type="file" class="form-control-file form-control-sm"></td>
                                <td><button type="button" class="btn btn-xs btn-outline-danger remove-retirement-item-row"><i class="fas fa-trash"></i></button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-right">New retirement total</th>
                                <th><input type="text" class="form-control form-control-sm retirement-items-total" value="0.00" readonly></th>
                                <th colspan="4"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <x-adminlte-input name="amount_retired" label="Actual Expenditure Fallback" type="number" min="0" step="0.01" value="{{ old('amount_retired') }}" placeholder="Use only when not entering item rows"/>
                <x-adminlte-textarea name="retirement_notes" label="Retirement Notes" rows="3" placeholder="Summarize receipts, activity report, attendance sheet, photos, unused balance, or overspending">{{ old('retirement_notes', $advance->retirement_notes) }}</x-adminlte-textarea>
                <x-slot name="footerSlot">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="advance-retire-form-{{ $advance->id }}" class="btn btn-warning">Submit Retirement</button>
                </x-slot>
            </form>
        </x-adminlte-modal>
    @endforeach
@stop

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const documentTypeOptions = `@foreach($documentTypes as $type)<option value="{{ $type }}" @selected($type === 'Receipt')>{{ $type }}</option>@endforeach`;

            const requestBody = document.getElementById('request-items-body');
            const addRequestButton = document.getElementById('add-request-item-row');

            const calculateRequestRow = (row) => {
                const days = Number(row.querySelector('.request-item-days')?.value || 0);
                const quantity = Number(row.querySelector('.request-item-quantity')?.value || 1);
                const rate = Number(row.querySelector('.request-item-rate')?.value || 0);
                const total = row.querySelector('.request-item-total');

                if (total) {
                    total.value = (rate * (days || quantity)).toFixed(2);
                }
            };

            const requestRowTemplate = (index) => `
                <tr>
                    <td><input name="items[${index}][project]" list="advance-project-options" class="form-control form-control-sm" placeholder="Select or type project"></td>
                    <td><input name="items[${index}][activity]" list="advance-activity-options" class="form-control form-control-sm" placeholder="Select or type activity"></td>
                    <td><input name="items[${index}][item_requested]" class="form-control form-control-sm" placeholder="Transport, meals, supplies"></td>
                    <td><input name="items[${index}][number_of_days]" type="number" min="1" class="form-control form-control-sm request-item-days"></td>
                    <td><input name="items[${index}][location]" class="form-control form-control-sm" placeholder="Location"></td>
                    <td><input name="items[${index}][start_date]" type="date" class="form-control form-control-sm"></td>
                    <td><input name="items[${index}][end_date]" type="date" class="form-control form-control-sm"></td>
                    <td><input name="items[${index}][rate_amount]" type="number" min="0" step="0.01" class="form-control form-control-sm request-item-rate"></td>
                    <td><input name="items[${index}][quantity]" type="number" min="1" class="form-control form-control-sm request-item-quantity" value="1"></td>
                    <td><input type="text" class="form-control form-control-sm request-item-total" value="0.00" readonly></td>
                    <td><button type="button" class="btn btn-xs btn-outline-danger remove-request-item-row"><i class="fas fa-trash"></i></button></td>
                </tr>
            `;

            addRequestButton?.addEventListener('click', () => {
                const index = Number(requestBody.dataset.nextIndex || 0);
                requestBody.insertAdjacentHTML('beforeend', requestRowTemplate(index));
                requestBody.dataset.nextIndex = String(index + 1);
            });

            requestBody?.addEventListener('input', (event) => {
                if (event.target.matches('.request-item-days, .request-item-rate, .request-item-quantity')) {
                    calculateRequestRow(event.target.closest('tr'));
                }
            });

            requestBody?.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-request-item-row');

                if (button && requestBody.querySelectorAll('tr').length > 1) {
                    button.closest('tr').remove();
                }
            });

            requestBody?.querySelectorAll('tr').forEach(calculateRequestRow);

            const calculateRetirementTotal = (body) => {
                const total = Array.from(body.querySelectorAll('.retirement-item-amount'))
                    .reduce((sum, input) => sum + Number(input.value || 0), 0);
                const totalInput = body.closest('table')?.querySelector('.retirement-items-total');

                if (totalInput) {
                    totalInput.value = total.toFixed(2);
                }
            };

            const retirementRowTemplate = (index) => `
                <tr>
                    <td><input name="retirement_items[${index}][item_description]" class="form-control form-control-sm" placeholder="Transport receipt, meals, venue..." required></td>
                    <td><input name="retirement_items[${index}][project]" list="advance-project-options" class="form-control form-control-sm" placeholder="Select or type project"></td>
                    <td><input name="retirement_items[${index}][activity]" list="advance-activity-options" class="form-control form-control-sm" placeholder="Select or type activity"></td>
                    <td><input name="retirement_items[${index}][amount]" type="number" min="0" step="0.01" class="form-control form-control-sm retirement-item-amount" placeholder="0.00" required></td>
                    <td><select name="retirement_items[${index}][document_type]" class="form-control form-control-sm">${documentTypeOptions}</select></td>
                    <td><input name="retirement_items[${index}][document_title]" class="form-control form-control-sm" placeholder="Document title"></td>
                    <td><input name="retirement_items[${index}][document_file]" type="file" class="form-control-file form-control-sm"></td>
                    <td><button type="button" class="btn btn-xs btn-outline-danger remove-retirement-item-row"><i class="fas fa-trash"></i></button></td>
                </tr>
            `;

            document.querySelectorAll('.add-retirement-item-row').forEach((button) => {
                button.addEventListener('click', () => {
                    const body = document.querySelector(button.dataset.target);
                    const index = Number(body.dataset.nextIndex || 0);
                    body.insertAdjacentHTML('beforeend', retirementRowTemplate(index));
                    body.dataset.nextIndex = String(index + 1);
                });
            });

            document.addEventListener('input', (event) => {
                if (event.target.matches('.retirement-item-amount')) {
                    calculateRetirementTotal(event.target.closest('tbody'));
                }
            });

            document.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-retirement-item-row');

                if (! button) {
                    return;
                }

                const body = button.closest('tbody');

                if (body.querySelectorAll('tr').length > 1) {
                    button.closest('tr').remove();
                    calculateRetirementTotal(body);
                }
            });

            document.querySelectorAll('[id^="retirement-items-body-"]').forEach(calculateRetirementTotal);
        });
    </script>
@endpush
