# Sariel ERP

Sariel ERP is a multi-tenant enterprise resource planning system built for organizations that need HR, payroll, project management, finance workflows, subscriptions, and tenant-specific document branding in one platform.

The system is designed so each subscribed organization works in its own tenant context. Organization data, module access, branding assets, payroll documents, project records, and exported files are scoped to the active organization.

## Core Capabilities

- Multi-tenant organization management
- Platform Admin console for organizations, subscriptions, modules, billing, users, audit, and reports
- Organization Admin branding controls
- HRM employee records, departments, positions, contracts, leave, attendance, and timesheets
- Payroll periods, payroll runs, payslips, allowances, deductions, statutory items, and reports
- Employee self-service for payslips, leave, advances, timesheets, and profile details
- Advance request and retirement workflow
- Project Management for projects, donors, budgets, work plans, activities, risks/issues, deliverables, documents, indicators, and reports
- Tenant-branded PDF/export documents
- Role and permission based access control
- Email MFA support
- System backup and operational readiness tooling

## Tenant Branding

Organization branding is controlled from the organization branding page. Admins can manage:

- Organization name and contact details
- Address, phone, email, and website
- Main organization logo
- Document header logo
- Optional footer logo
- Primary and secondary colors
- Document footer text
- Optional official stamp or signature image

Tenant documents use the organization branding, not Sariel ERP branding. Sariel ERP branding is reserved for platform-level screens such as login, subscriptions, billing, and the Platform Admin dashboard.

## Main Modules

### HRM

Manages employee records, employment details, departments, positions, contracts, leave requests, attendance records, timesheets, HR reports, and employee documents.

### Payroll

Supports payroll periods, payroll runs, salary structures, earnings, deductions, statutory items, payslip generation, and PDF export. Payslips use the tenant branding and include employee details, earnings, deductions, net pay summary, approval/signature section, and footer notes.

### Project Management

Supports project portfolio operations, including:

- Projects
- Donors
- Budgets
- Work plans
- Activities
- Risks and issues
- Deliverables
- Documents
- Indicators (M&E)
- Financial reports
- Project reports

### Platform Administration

Platform Admins manage organizations, subscription plans, module activation, users, security settings, backups, audit visibility, and platform reports.

## Access Control

The app uses role and permission checks to control what each user can see or modify. Project, HR, payroll, and branding records are scoped to the active organization. Employees can only view their own self-service records where applicable, while HR/Finance users can access records based on assigned permissions.

## Technology Stack

- PHP / Laravel
- MySQL or compatible database
- Blade views with AdminLTE UI
- DOMPDF for PDF document export
- Vite frontend assets
- PHPUnit feature and unit tests

## Local Setup

1. Install PHP dependencies:

```bash
composer install
```

2. Install frontend dependencies:

```bash
npm install
```

3. Copy the environment file:

```bash
cp .env.example .env
```

4. Configure database and mail settings in `.env`.

5. Generate the application key:

```bash
php artisan key:generate
```

6. Run migrations and seeders:

```bash
php artisan migrate --seed
```

7. Link public storage for uploaded logos and documents:

```bash
php artisan storage:link
```

8. Build frontend assets:

```bash
npm run build
```

9. Start the application:

```bash
php artisan serve
```

## Useful Commands

Run tests:

```bash
php artisan test
```

Clear Laravel caches:

```bash
php artisan optimize:clear
```

Create a platform super admin, if configured in the app command:

```bash
php artisan platform:create-super-admin admin@example.com
```

## Repository Notes

Do not commit `.env`, generated cache files, uploaded private files, or dependency folders such as `vendor` and `node_modules`. Use `.env.example` for safe environment defaults.

## Status

Sariel ERP is under active development. Current work focuses on tenant branding, payroll document generation, module subscription controls, and full CRUD management across the Project Management module.
