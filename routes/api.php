<?php

use App\Http\Controllers\Api\HRM\AttendanceController;
use App\Http\Controllers\Api\HRM\ContractController;
use App\Http\Controllers\Api\HRM\DepartmentController;
use App\Http\Controllers\Api\HRM\EmployeeController;
use App\Http\Controllers\Api\HRM\HrReportController;
use App\Http\Controllers\Api\HRM\LeaveRequestController;
use App\Http\Controllers\Api\HRM\PayrollPeriodController;
use App\Http\Controllers\Api\HRM\PayrollReportController;
use App\Http\Controllers\Api\HRM\PayrollRunController;
use App\Http\Controllers\Api\HRM\PayslipController;
use App\Http\Controllers\Api\HRM\PositionController;
use App\Http\Controllers\Api\HRM\SalaryStructureController;
use App\Http\Controllers\Api\HRM\TimesheetController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.context'])->prefix('hrm')->group(function () {
    Route::middleware(['can:hrm.manage', 'module.active:hr_management'])->group(function () {
        Route::apiResource('departments', DepartmentController::class)->only(['index', 'store', 'update']);
        Route::apiResource('positions', PositionController::class)->only(['index', 'store', 'update']);
        Route::apiResource('employees', EmployeeController::class);
        Route::apiResource('contracts', ContractController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware(['can:hrm.leave.request', 'module.active:leave_management'])->group(function () {
        Route::apiResource('leave-requests', LeaveRequestController::class)->only(['index', 'store']);
        Route::post('leave-requests/{leaveRequest}/supervisor-approve', [LeaveRequestController::class, 'supervisorApprove']);
        Route::post('leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve']);
        Route::post('leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject']);
    });

    Route::middleware(['can:hrm.attendance.manage', 'module.active:timesheet_management'])->group(function () {
        Route::apiResource('attendance', AttendanceController::class)->only(['index', 'store']);
    });

    Route::middleware(['can:hrm.timesheets.manage', 'module.active:timesheet_management'])->group(function () {
        Route::apiResource('timesheets', TimesheetController::class)->only(['index', 'store']);
        Route::post('timesheets/{timesheet}/approve', [TimesheetController::class, 'approve']);
    });

    Route::get('reports/summary', [HrReportController::class, 'summary'])
        ->middleware(['can:hrm.view', 'module.active:hr_management']);
});

Route::middleware(['auth', 'tenant.context', 'module.active:payroll'])->prefix('payroll')->group(function () {
    Route::middleware('can:payroll.manage')->group(function () {
        Route::apiResource('salary-structures', SalaryStructureController::class)->only(['index', 'store', 'update']);
        Route::apiResource('periods', PayrollPeriodController::class)->only(['index', 'store']);
        Route::post('payslips/{payrollItem}/generate', [PayslipController::class, 'generate']);
    });

    Route::middleware('can:payroll.process')->group(function () {
        Route::apiResource('runs', PayrollRunController::class)->only(['index', 'store']);
        Route::post('runs/{payrollRun}/review', [PayrollRunController::class, 'review']);
        Route::post('runs/{payrollRun}/approve', [PayrollRunController::class, 'approve']);
        Route::post('runs/{payrollRun}/mark-paid', [PayrollRunController::class, 'markPaid']);
    });

    Route::get('payslips', [PayslipController::class, 'index'])->middleware('can:payroll.payslip.view-own');
    Route::get('reports/summary', [PayrollReportController::class, 'summary'])->middleware('can:payroll.view');
});
