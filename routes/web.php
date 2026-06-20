<?php

use App\Http\Controllers\Admin\UserRolePageController;
use App\Http\Controllers\Admin\OrganizationPageController;
use App\Http\Controllers\Admin\PlatformConsoleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\EmployeeSelfServicePageController;
use App\Http\Controllers\HRM\AttendancePageController;
use App\Http\Controllers\HRM\AdvanceRetirementPageController;
use App\Http\Controllers\HRM\ContractPageController;
use App\Http\Controllers\HRM\ConfigurationPageController;
use App\Http\Controllers\HRM\DashboardController;
use App\Http\Controllers\HRM\EmployeePageController;
use App\Http\Controllers\HRM\EmployeeDocumentPageController;
use App\Http\Controllers\HRM\LeaveCalendarPageController;
use App\Http\Controllers\HRM\LeaveRequestPageController;
use App\Http\Controllers\HRM\PayrollRunPageController;
use App\Http\Controllers\HRM\PayslipPageController;
use App\Http\Controllers\HRM\ReportsPageController;
use App\Http\Controllers\HRM\SalarySetupPageController;
use App\Http\Controllers\HRM\StructurePageController;
use App\Http\Controllers\HRM\TimesheetPageController;
use App\Http\Controllers\OrganizationBrandingController;
use App\Http\Controllers\OrganizationSubscriptionPageController;
use App\Http\Controllers\ProjectModulePageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store']);
Route::get('/password/reset', [PasswordResetController::class, 'request'])
    ->middleware('guest')
    ->name('password.request');
Route::post('/password/email', [PasswordResetController::class, 'email'])
    ->middleware('guest')
    ->name('password.email');
Route::get('/password/reset/{token}', [PasswordResetController::class, 'reset'])
    ->middleware('guest')
    ->name('password.reset');
Route::post('/password/reset', [PasswordResetController::class, 'update'])
    ->middleware('guest')
    ->name('password.update');
Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
    ->middleware('guest')
    ->name('two-factor.show');
Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'verify'])
    ->middleware('guest')
    ->name('two-factor.verify');
Route::post('/two-factor-challenge/resend', [TwoFactorChallengeController::class, 'resend'])
    ->middleware('guest')
    ->name('two-factor.resend');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
Route::get('/logout', [LoginController::class, 'destroy']);

Route::middleware(['auth', 'tenant.context'])->group(function () {
Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
Route::get('/self-service', EmployeeSelfServicePageController::class)
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.index');
Route::put('/self-service/profile', [EmployeeSelfServicePageController::class, 'updateProfile'])
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.profile.update');
Route::put('/self-service/password', [EmployeeSelfServicePageController::class, 'updatePassword'])
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.password.update');
Route::put('/self-service/two-factor', [EmployeeSelfServicePageController::class, 'updateTwoFactor'])
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.two-factor.update');
Route::post('/self-service/attendance/clock-in', [EmployeeSelfServicePageController::class, 'clockIn'])
    ->middleware(['can:hrm.view', 'module.active:timesheet_management'])
    ->name('self-service.attendance.clock-in');
Route::post('/self-service/attendance/clock-out', [EmployeeSelfServicePageController::class, 'clockOut'])
    ->middleware(['can:hrm.view', 'module.active:timesheet_management'])
    ->name('self-service.attendance.clock-out');
Route::post('/self-service/attendance/corrections', [EmployeeSelfServicePageController::class, 'storeAttendanceCorrection'])
    ->middleware(['can:hrm.view', 'module.active:timesheet_management'])
    ->name('self-service.attendance.corrections.store');
Route::post('/self-service/documents', [EmployeeSelfServicePageController::class, 'storeDocument'])
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.documents.store');
Route::get('/self-service/documents/{document}/download', [EmployeeSelfServicePageController::class, 'downloadDocument'])
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.documents.download');
Route::get('/self-service/contracts/{contract}/download', [EmployeeSelfServicePageController::class, 'downloadContract'])
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.contracts.download');
Route::get('/self-service/hr-forms/{form}/download', [EmployeeSelfServicePageController::class, 'downloadHrForm'])
    ->middleware(['can:hrm.view', 'module.active:hr_management'])
    ->name('self-service.hr-forms.download');
Route::post('/self-service/timesheets', [EmployeeSelfServicePageController::class, 'storeTimesheet'])
    ->middleware(['can:hrm.timesheets.submit', 'module.active:timesheet_management'])
    ->name('self-service.timesheets.store');
Route::post('/self-service/advances', [EmployeeSelfServicePageController::class, 'storeAdvance'])
    ->middleware(['can:advance.request', 'module.active:advance_retirement'])
    ->name('self-service.advances.store');
Route::post('/self-service/advances/{advanceRequest}/documents', [EmployeeSelfServicePageController::class, 'uploadAdvanceDocument'])
    ->middleware(['can:advance.upload-evidence', 'module.active:advance_retirement'])
    ->name('self-service.advances.documents.store');
Route::get('/self-service/advances/documents/{document}/download', [EmployeeSelfServicePageController::class, 'downloadAdvanceDocument'])
    ->middleware(['can:advance.upload-evidence', 'module.active:advance_retirement'])
    ->name('self-service.advances.documents.download');
Route::get('/organization/subscription', OrganizationSubscriptionPageController::class)
    ->middleware('can:users.manage')
    ->name('organization.subscription.show');
Route::get('/organization/branding', [OrganizationBrandingController::class, 'show'])
    ->middleware('can:users.manage')
    ->name('organization.branding.show');
Route::put('/organization/branding', [OrganizationBrandingController::class, 'update'])
    ->middleware('can:users.manage')
    ->name('organization.branding.update');

Route::get('/projects', ProjectModulePageController::class)
    ->middleware(['can:projects.view', 'module.active:project_management'])
    ->name('projects.index');
Route::post('/projects', [ProjectModulePageController::class, 'storeProject'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.store');
Route::put('/projects/{project}', [ProjectModulePageController::class, 'updateProject'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.update');
Route::delete('/projects/{project}', [ProjectModulePageController::class, 'destroyProject'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.destroy');
Route::post('/projects/donors', [ProjectModulePageController::class, 'storeDonor'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.donors.store');
Route::put('/projects/donors/{donor}', [ProjectModulePageController::class, 'updateDonor'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.donors.update');
Route::delete('/projects/donors/{donor}', [ProjectModulePageController::class, 'destroyDonor'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.donors.destroy');
Route::post('/projects/budgets', [ProjectModulePageController::class, 'storeBudgetLine'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.budgets.store');
Route::put('/projects/budgets/{budgetLine}', [ProjectModulePageController::class, 'updateBudgetLine'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.budgets.update');
Route::delete('/projects/budgets/{budgetLine}', [ProjectModulePageController::class, 'destroyBudgetLine'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.budgets.destroy');
Route::post('/projects/work-plans', [ProjectModulePageController::class, 'storeWorkPlan'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.work-plans.store');
Route::put('/projects/work-plans/{workPlan}', [ProjectModulePageController::class, 'updateWorkPlan'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.work-plans.update');
Route::delete('/projects/work-plans/{workPlan}', [ProjectModulePageController::class, 'destroyWorkPlan'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.work-plans.destroy');
Route::post('/projects/activities', [ProjectModulePageController::class, 'storeActivity'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.activities.store');
Route::put('/projects/activities/{activity}', [ProjectModulePageController::class, 'updateActivity'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.activities.update');
Route::delete('/projects/activities/{activity}', [ProjectModulePageController::class, 'destroyActivity'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.activities.destroy');
Route::post('/projects/risks', [ProjectModulePageController::class, 'storeRisk'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.risks.store');
Route::put('/projects/risks/{risk}', [ProjectModulePageController::class, 'updateRisk'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.risks.update');
Route::delete('/projects/risks/{risk}', [ProjectModulePageController::class, 'destroyRisk'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.risks.destroy');
Route::post('/projects/deliverables', [ProjectModulePageController::class, 'storeDeliverable'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.deliverables.store');
Route::put('/projects/deliverables/{deliverable}', [ProjectModulePageController::class, 'updateDeliverable'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.deliverables.update');
Route::delete('/projects/deliverables/{deliverable}', [ProjectModulePageController::class, 'destroyDeliverable'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.deliverables.destroy');
Route::post('/projects/documents', [ProjectModulePageController::class, 'storeDocument'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.documents.store');
Route::put('/projects/documents/{document}', [ProjectModulePageController::class, 'updateDocument'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.documents.update');
Route::delete('/projects/documents/{document}', [ProjectModulePageController::class, 'destroyDocument'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.documents.destroy');
Route::get('/projects/documents/{document}/download', [ProjectModulePageController::class, 'downloadDocument'])
    ->middleware(['can:projects.view', 'module.active:project_management'])
    ->name('projects.documents.download');
Route::post('/projects/reports', [ProjectModulePageController::class, 'storeProjectReport'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.reports.store');
Route::put('/projects/reports/{report}', [ProjectModulePageController::class, 'updateProjectReport'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.reports.update');
Route::delete('/projects/reports/{report}', [ProjectModulePageController::class, 'destroyProjectReport'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.reports.destroy');
Route::post('/projects/indicators', [ProjectModulePageController::class, 'storeIndicator'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.indicators.store');
Route::put('/projects/indicators/{indicator}', [ProjectModulePageController::class, 'updateIndicator'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.indicators.update');
Route::delete('/projects/indicators/{indicator}', [ProjectModulePageController::class, 'destroyIndicator'])
    ->middleware(['can:projects.manage', 'module.active:project_management'])
    ->name('projects.indicators.destroy');

Route::middleware('can:platform.manage')->group(function () {
    Route::get('/admin/platform', [PlatformConsoleController::class, 'overview'])->name('admin.platform.overview');
    Route::get('/admin/platform/subscriptions', [PlatformConsoleController::class, 'subscriptions'])->name('admin.platform.subscriptions');
    Route::post('/admin/platform/subscriptions/plans', [PlatformConsoleController::class, 'storePlan'])->name('admin.platform.plans.store');
    Route::get('/admin/platform/security', [PlatformConsoleController::class, 'security'])->name('admin.platform.security');
    Route::get('/admin/platform/users', [PlatformConsoleController::class, 'users'])->name('admin.platform.users');
    Route::post('/admin/platform/users', [PlatformConsoleController::class, 'storeUser'])->name('admin.platform.users.store');
    Route::put('/admin/platform/users/{user}', [PlatformConsoleController::class, 'updateUser'])->name('admin.platform.users.update');
    Route::get('/admin/platform/system', [PlatformConsoleController::class, 'system'])->name('admin.platform.system');
    Route::get('/admin/platform/reports', [PlatformConsoleController::class, 'reports'])->name('admin.platform.reports');
    Route::put('/admin/platform/system/settings', [PlatformConsoleController::class, 'updateSettings'])->name('admin.platform.settings.update');
    Route::put('/admin/platform/support-tickets/{ticket}', [PlatformConsoleController::class, 'updateTicket'])->name('admin.platform.tickets.update');
    Route::post('/admin/platform/backups', [PlatformConsoleController::class, 'triggerBackup'])->name('admin.platform.backups.store');
    Route::post('/admin/platform/users/{user}/lock', [PlatformConsoleController::class, 'lockUser'])->name('admin.platform.users.lock');
    Route::post('/admin/platform/users/{user}/unlock', [PlatformConsoleController::class, 'unlockUser'])->name('admin.platform.users.unlock');
    Route::post('/admin/platform/users/{user}/force-password-reset', [PlatformConsoleController::class, 'forceUserPasswordReset'])->name('admin.platform.users.force-password-reset');
    Route::get('/admin/organizations', [OrganizationPageController::class, 'index'])->name('admin.organizations.index');
    Route::post('/admin/organizations', [OrganizationPageController::class, 'store'])->name('admin.organizations.store');
    Route::put('/admin/organizations/{organization}', [OrganizationPageController::class, 'update'])->name('admin.organizations.update');
    Route::put('/admin/organizations/{organization}/status', [OrganizationPageController::class, 'updateStatus'])->name('admin.organizations.status.update');
    Route::put('/admin/organizations/{organization}/modules', [OrganizationPageController::class, 'updateModules'])->name('admin.organizations.modules.update');
    Route::post('/admin/organizations/{organization}/admins', [OrganizationPageController::class, 'storeAdmin'])->name('admin.organizations.admins.store');
    Route::put('/admin/organizations/{organization}/admins/{user}', [OrganizationPageController::class, 'updateAdmin'])->name('admin.organizations.admins.update');
});

Route::middleware(['can:users.manage', 'module.active:hr_management'])->group(function () {
    Route::get('/admin/users', [UserRolePageController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [UserRolePageController::class, 'store'])->name('admin.users.store');
    Route::put('/admin/users/{user}', [UserRolePageController::class, 'update'])->name('admin.users.update');
});

Route::middleware(['can:hrm.manage', 'module.active:hr_management'])->group(function () {
    Route::get('/hrm/structure', [StructurePageController::class, 'index'])->name('hrm.structure.index');
    Route::post('/hrm/structure/departments', [StructurePageController::class, 'storeDepartment'])->name('hrm.structure.departments.store');
    Route::put('/hrm/structure/departments/{department}', [StructurePageController::class, 'updateDepartment'])->name('hrm.structure.departments.update');
    Route::delete('/hrm/structure/departments/{department}', [StructurePageController::class, 'destroyDepartment'])->name('hrm.structure.departments.destroy');
    Route::post('/hrm/structure/positions', [StructurePageController::class, 'storePosition'])->name('hrm.structure.positions.store');
    Route::put('/hrm/structure/positions/{position}', [StructurePageController::class, 'updatePosition'])->name('hrm.structure.positions.update');
    Route::delete('/hrm/structure/positions/{position}', [StructurePageController::class, 'destroyPosition'])->name('hrm.structure.positions.destroy');

    Route::get('/hrm/configuration', [ConfigurationPageController::class, 'index'])->name('hrm.configuration.index');
    Route::post('/hrm/configuration/leave-types', [ConfigurationPageController::class, 'storeLeaveType'])->name('hrm.configuration.leave-types.store');
    Route::put('/hrm/configuration/leave-types/{leaveType}', [ConfigurationPageController::class, 'updateLeaveType'])->name('hrm.configuration.leave-types.update');
    Route::delete('/hrm/configuration/leave-types/{leaveType}', [ConfigurationPageController::class, 'destroyLeaveType'])->name('hrm.configuration.leave-types.destroy');
    Route::post('/hrm/configuration/holidays', [ConfigurationPageController::class, 'storeHoliday'])->name('hrm.configuration.holidays.store');
    Route::put('/hrm/configuration/holidays/{holiday}', [ConfigurationPageController::class, 'updateHoliday'])->name('hrm.configuration.holidays.update');
    Route::delete('/hrm/configuration/holidays/{holiday}', [ConfigurationPageController::class, 'destroyHoliday'])->name('hrm.configuration.holidays.destroy');
    Route::post('/hrm/configuration/salary-grades', [ConfigurationPageController::class, 'storeSalaryGrade'])->name('hrm.configuration.salary-grades.store');
    Route::put('/hrm/configuration/salary-grades/{salaryGrade}', [ConfigurationPageController::class, 'updateSalaryGrade'])->name('hrm.configuration.salary-grades.update');
    Route::delete('/hrm/configuration/salary-grades/{salaryGrade}', [ConfigurationPageController::class, 'destroySalaryGrade'])->name('hrm.configuration.salary-grades.destroy');
    Route::put('/hrm/configuration/advance-policy', [ConfigurationPageController::class, 'updateAdvancePolicy'])->name('hrm.configuration.advance-policy.update');

    Route::get('/hrm/employees', [EmployeePageController::class, 'index'])->name('hrm.employees.index');
    Route::post('/hrm/employees', [EmployeePageController::class, 'store'])->name('hrm.employees.store');
    Route::get('/hrm/employees/{employee}/edit', [EmployeePageController::class, 'edit'])->name('hrm.employees.edit');
    Route::put('/hrm/employees/{employee}', [EmployeePageController::class, 'update'])->name('hrm.employees.update');
    Route::delete('/hrm/employees/{employee}', [EmployeePageController::class, 'destroy'])->name('hrm.employees.destroy');

    Route::get('/hrm/documents', [EmployeeDocumentPageController::class, 'index'])->name('hrm.documents.index');
    Route::post('/hrm/documents', [EmployeeDocumentPageController::class, 'store'])->name('hrm.documents.store');
    Route::delete('/hrm/documents/{document}', [EmployeeDocumentPageController::class, 'destroy'])->name('hrm.documents.destroy');

    Route::get('/hrm/contracts', [ContractPageController::class, 'index'])->name('hrm.contracts.index');
    Route::post('/hrm/contracts', [ContractPageController::class, 'store'])->name('hrm.contracts.store');
    Route::put('/hrm/contracts/{contract}', [ContractPageController::class, 'update'])->name('hrm.contracts.update');
    Route::delete('/hrm/contracts/{contract}', [ContractPageController::class, 'destroy'])->name('hrm.contracts.destroy');
});

Route::get('/hrm/documents/{document}/download', [EmployeeDocumentPageController::class, 'download'])
    ->middleware(['can:hrm.documents.download', 'module.active:hr_management'])
    ->name('hrm.documents.download');

Route::get('/hrm/attendance', [AttendancePageController::class, 'index'])->middleware(['can:hrm.attendance.manage', 'module.active:timesheet_management'])->name('hrm.attendance.index');
Route::post('/hrm/attendance', [AttendancePageController::class, 'store'])->middleware(['can:hrm.attendance.manage', 'module.active:timesheet_management'])->name('hrm.attendance.store');

Route::middleware(['can:advance.view', 'module.active:advance_retirement'])->group(function () {
    Route::get('/advance-retirement', [AdvanceRetirementPageController::class, 'index'])->name('advance-retirement.index');
    Route::post('/advance-retirement', [AdvanceRetirementPageController::class, 'store'])->middleware('can:advance.request')->name('advance-retirement.store');
    Route::post('/advance-retirement/{advanceRequest}/supervisor-recommend', [AdvanceRetirementPageController::class, 'supervisorRecommend'])->middleware('can:advance.supervisor-approve')->name('advance-retirement.supervisor-recommend');
    Route::post('/advance-retirement/{advanceRequest}/approve', [AdvanceRetirementPageController::class, 'approve'])->middleware('can:advance.supervisor-approve')->name('advance-retirement.approve');
    Route::post('/advance-retirement/{advanceRequest}/return-correction', [AdvanceRetirementPageController::class, 'returnForCorrection'])->name('advance-retirement.return-correction');
    Route::post('/advance-retirement/{advanceRequest}/mark-paid', [AdvanceRetirementPageController::class, 'markPaid'])->middleware('can:advance.pay')->name('advance-retirement.mark-paid');
    Route::post('/advance-retirement/{advanceRequest}/refund', [AdvanceRetirementPageController::class, 'recordRefund'])->middleware('can:advance.pay')->name('advance-retirement.refund');
    Route::post('/advance-retirement/{advanceRequest}/reimbursement', [AdvanceRetirementPageController::class, 'recordReimbursement'])->middleware('can:advance.pay')->name('advance-retirement.reimbursement');
    Route::post('/advance-retirement/{advanceRequest}/retire', [AdvanceRetirementPageController::class, 'retire'])->middleware('can:advance.retire')->name('advance-retirement.retire');
    Route::post('/advance-retirement/{advanceRequest}/reject', [AdvanceRetirementPageController::class, 'reject'])->name('advance-retirement.reject');
    Route::post('/advance-retirement/{advanceRequest}/documents', [AdvanceRetirementPageController::class, 'uploadDocument'])->name('advance-retirement.documents.store');
    Route::get('/advance-retirement/documents/{document}', [AdvanceRetirementPageController::class, 'downloadDocument'])->name('advance-retirement.documents.download');
    Route::delete('/advance-retirement/documents/{document}', [AdvanceRetirementPageController::class, 'destroyDocument'])->name('advance-retirement.documents.destroy');
});

Route::get('/hrm/leave-calendar', LeaveCalendarPageController::class)->middleware(['can:hrm.view', 'module.active:leave_management'])->name('hrm.leave-calendar.index');
Route::get('/hrm/leave-requests', [LeaveRequestPageController::class, 'index'])->middleware(['can:hrm.leave.request', 'module.active:leave_management'])->name('hrm.leave-requests.index');
Route::post('/hrm/leave-balances', [LeaveRequestPageController::class, 'storeBalance'])->middleware(['can:hrm.manage', 'module.active:leave_management'])->name('hrm.leave-balances.store');
Route::post('/hrm/leave-requests', [LeaveRequestPageController::class, 'store'])->middleware(['can:hrm.leave.request', 'module.active:leave_management'])->name('hrm.leave-requests.store');
Route::post('/hrm/leave-requests/{leaveRequest}/supervisor-approve', [LeaveRequestPageController::class, 'supervisorApprove'])->middleware(['can:hrm.leave.supervisor-approve', 'module.active:leave_management'])->name('hrm.leave-requests.supervisor-approve');
Route::post('/hrm/leave-requests/{leaveRequest}/approve', [LeaveRequestPageController::class, 'approve'])->middleware(['can:hrm.leave.approve', 'module.active:leave_management'])->name('hrm.leave-requests.approve');
Route::post('/hrm/leave-requests/{leaveRequest}/reject', [LeaveRequestPageController::class, 'reject'])->middleware(['can:hrm.leave.request', 'module.active:leave_management'])->name('hrm.leave-requests.reject');
Route::post('/hrm/leave-requests/{leaveRequest}/cancel', [LeaveRequestPageController::class, 'cancel'])->middleware(['can:hrm.leave.request', 'module.active:leave_management'])->name('hrm.leave-requests.cancel');

Route::get('/hrm/timesheets', [TimesheetPageController::class, 'index'])->middleware(['can:hrm.timesheets.submit', 'module.active:timesheet_management'])->name('hrm.timesheets.index');
Route::get('/hrm/timesheets/export', [TimesheetPageController::class, 'export'])->middleware(['can:hrm.timesheets.manage', 'module.active:timesheet_management'])->name('hrm.timesheets.export');
Route::post('/hrm/timesheets', [TimesheetPageController::class, 'store'])->middleware(['can:hrm.timesheets.submit', 'module.active:timesheet_management'])->name('hrm.timesheets.store');
Route::post('/hrm/timesheets/{timesheet}/approve', [TimesheetPageController::class, 'approve'])->middleware(['can:hrm.timesheets.manage', 'module.active:timesheet_management'])->name('hrm.timesheets.approve');
Route::post('/hrm/timesheets/{timesheet}/reject', [TimesheetPageController::class, 'reject'])->middleware(['can:hrm.timesheets.manage', 'module.active:timesheet_management'])->name('hrm.timesheets.reject');

Route::middleware(['can:payroll.manage', 'module.active:payroll'])->group(function () {
    Route::get('/payroll/salary-setup', [SalarySetupPageController::class, 'index'])->name('payroll.salary-setup.index');
    Route::post('/payroll/salary-setup/salaries', [SalarySetupPageController::class, 'storeSalary'])->name('payroll.salary-setup.salary.store');
    Route::put('/payroll/salary-setup/salaries/{salaryStructure}', [SalarySetupPageController::class, 'updateSalary'])->name('payroll.salary-setup.salary.update');
    Route::post('/payroll/salary-setup/allowances', [SalarySetupPageController::class, 'storeAllowance'])->name('payroll.salary-setup.allowances.store');
    Route::delete('/payroll/salary-setup/allowances/{allowance}', [SalarySetupPageController::class, 'destroyAllowance'])->name('payroll.salary-setup.allowances.destroy');
    Route::post('/payroll/salary-setup/deductions', [SalarySetupPageController::class, 'storeDeduction'])->name('payroll.salary-setup.deductions.store');
    Route::delete('/payroll/salary-setup/deductions/{deduction}', [SalarySetupPageController::class, 'destroyDeduction'])->name('payroll.salary-setup.deductions.destroy');
    Route::post('/payroll/salary-setup/statutory-items', [SalarySetupPageController::class, 'storeStatutoryItem'])->name('payroll.salary-setup.statutory-items.store');
    Route::delete('/payroll/salary-setup/statutory-items/{statutoryItem}', [SalarySetupPageController::class, 'destroyStatutoryItem'])->name('payroll.salary-setup.statutory-items.destroy');
});

Route::middleware(['can:payroll.process', 'module.active:payroll'])->group(function () {
    Route::get('/payroll/runs', [PayrollRunPageController::class, 'index'])->name('payroll.runs.index');
    Route::post('/payroll/runs/periods', [PayrollRunPageController::class, 'storePeriod'])->name('payroll.runs.periods.store');
    Route::post('/payroll/runs', [PayrollRunPageController::class, 'store'])->name('payroll.runs.store');
    Route::post('/payroll/runs/{payrollRun}/review', [PayrollRunPageController::class, 'review'])->name('payroll.runs.review');
    Route::post('/payroll/runs/{payrollRun}/approve', [PayrollRunPageController::class, 'approve'])->name('payroll.runs.approve');
    Route::post('/payroll/runs/{payrollRun}/mark-paid', [PayrollRunPageController::class, 'markPaid'])->name('payroll.runs.mark-paid');
});

Route::get('/payroll/payslips', [PayslipPageController::class, 'index'])->middleware(['can:payroll.payslip.view-own', 'module.active:payroll'])->name('payroll.payslips.index');
Route::post('/payroll/payslips/{payrollItem}/generate', [PayslipPageController::class, 'generate'])->middleware(['can:payroll.manage', 'module.active:payroll'])->name('payroll.payslips.generate');
Route::get('/payroll/payslips/{payslip}/download', [PayslipPageController::class, 'download'])->middleware(['can:payroll.payslip.view-own', 'module.active:payroll'])->name('payroll.payslips.download');
Route::get('/payroll/payslips/{payslip}', [PayslipPageController::class, 'show'])->middleware(['can:payroll.payslip.view-own', 'module.active:payroll'])->name('payroll.payslips.show');

Route::get('/reports', [ReportsPageController::class, 'index'])->middleware(['can:payroll.view', 'module.active:payroll'])->name('reports.index');
});
