@extends('adminlte::page')

@section('title', 'Payslip '.$payslip->payslip_number)

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap no-print">
        <div>
            <h1 class="m-0">Payroll Slip</h1>
            <span class="text-muted">{{ $payslip->payslip_number }}</span>
        </div>
        <div class="mt-2 mt-sm-0">
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i class="fas fa-print mr-1"></i> Print
            </button>
            <a href="{{ route('payroll.payslips.download', $payslip) }}" class="btn btn-success btn-sm">
                <i class="fas fa-file-pdf mr-1"></i> Download PDF
            </a>
            <a href="{{ route('payroll.payslips.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
        </div>
    </div>
@stop

@section('content')
    @if(session('success'))
        <x-adminlte-alert theme="success" title="Done" dismissable class="no-print">
            {{ session('success') }}
        </x-adminlte-alert>
    @endif

    <div class="payslip-preview-shell">
        @include('payroll.payslips.partials.professional-slip')
    </div>
@stop
