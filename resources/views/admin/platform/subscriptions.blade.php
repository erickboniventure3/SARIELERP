@extends('adminlte::page')

@section('title', 'Subscriptions & Billing')

@include('partials.ui-polish')

@section('content_header')
    <h1 class="m-0">Subscriptions & Billing</h1>
    <span class="text-muted">Plans, renewals, invoices, revenue, discounts, and payment status</span>
@stop

@section('content')
    @if(session('success'))
        <x-adminlte-alert theme="success" title="Done" dismissable>{{ session('success') }}</x-adminlte-alert>
    @endif

    @if($errors->any())
        <x-adminlte-alert theme="danger" title="Please review the form" dismissable>
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </x-adminlte-alert>
    @endif

    <div class="row">
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Paid Revenue" text="{{ number_format($summary['paid'], 2) }}" icon="fas fa-dollar-sign" theme="success"/></div>
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Overdue" text="{{ number_format($summary['overdue'], 2) }}" icon="fas fa-exclamation-circle" theme="danger"/></div>
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Active Plans" text="{{ $summary['activePlans'] }}" icon="fas fa-layer-group" theme="info"/></div>
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Trial Tenants" text="{{ $summary['trialTenants'] }}" icon="fas fa-hourglass-half" theme="warning"/></div>
    </div>

    <div class="mb-3">
        <button type="button" class="btn btn-success btn-sm" data-toggle="collapse" data-target="#plan-form-panel">
            <i class="fas fa-plus mr-1"></i> Add or Update Plan
        </button>
    </div>

    <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="plan-form-panel">
        <x-adminlte-card title="Plan Configuration" icon="fas fa-layer-group" theme="success">
            <form method="POST" action="{{ route('admin.platform.plans.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-3"><x-adminlte-input name="name" label="Plan Name" value="{{ old('name') }}" required/></div>
                    <div class="col-md-2"><x-adminlte-input name="code" label="Code" value="{{ old('code') }}" required/></div>
                    <div class="col-md-2"><x-adminlte-input name="monthly_price" label="Monthly Price" type="number" step="0.01" value="{{ old('monthly_price', 0) }}" required/></div>
                    <div class="col-md-2"><x-adminlte-input name="max_users" label="Max Users" type="number" value="{{ old('max_users') }}"/></div>
                    <div class="col-md-2"><x-adminlte-input name="storage_gb" label="Storage GB" type="number" value="{{ old('storage_gb') }}"/></div>
                    <div class="col-md-1 pt-md-4">
                        <div class="custom-control custom-switch mt-md-2">
                            <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="plan-active" checked>
                            <label class="custom-control-label" for="plan-active">Active</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <x-adminlte-textarea name="features" label="Features" placeholder="One feature per line">{{ old('features') }}</x-adminlte-textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Save Plan</button>
            </form>
        </x-adminlte-card>
    </div>

    <x-adminlte-card title="Subscription Plans" icon="fas fa-layer-group" theme="primary">
        <div class="row">
            @foreach($plans as $plan)
                <div class="col-lg-3 col-md-6">
                    <div class="card border mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <h5 class="mb-1">{{ $plan->name }}</h5>
                                <span class="badge badge-{{ $plan->is_active ? 'success' : 'secondary' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                            </div>
                            <div class="h4 mb-1">USD {{ number_format($plan->monthly_price, 2) }}</div>
                            <div class="text-muted small">{{ $plan->max_users ? $plan->max_users.' users' : 'Unlimited users' }} &middot; {{ $plan->storage_gb ? $plan->storage_gb.' GB' : 'Flexible storage' }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-adminlte-card>

    <x-adminlte-card title="Payment History" icon="fas fa-file-invoice-dollar" theme="success">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Invoice</th><th>Organization</th><th>Plan</th><th>Amount</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($invoices as $invoice)
                        <tr>
                            <td><strong>{{ $invoice->invoice_number }}</strong></td>
                            <td>{{ $invoice->organization?->name }}</td>
                            <td>{{ $invoice->plan }}</td>
                            <td>{{ $invoice->currency }} {{ number_format($invoice->amount, 2) }}</td>
                            <td>{{ $invoice->due_date->format('M d, Y') }}</td>
                            <td><span class="badge badge-{{ $invoice->status === 'Paid' ? 'success' : ($invoice->status === 'Overdue' ? 'danger' : 'warning') }}">{{ $invoice->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($invoices->hasPages())<div class="mt-3">{{ $invoices->links() }}</div>@endif
    </x-adminlte-card>
@stop
