# SarielERP Go-Live Readiness Report

Date: 2026-06-17

## Executive Summary

Recommendation: Not Ready for Production.

Readiness score: 74 / 100.

The application has a solid Laravel/AdminLTE foundation, tenant-aware web routes, validation coverage for most HRM forms, and a passing automated test suite. During this audit, several high-impact issues were fixed, including API authorization gaps, unsafe allow-by-default permission checks, employee payslip API exposure, public storage of sensitive uploaded documents, and the previously fake backup trigger.

Production deployment should wait until the remaining environment, backup/recovery, operational, and assurance gaps are closed.

## Critical and High Issues Resolved

| Severity | Area | Problem | Business Impact | Fix Implemented |
| --- | --- | --- | --- | --- |
| Critical | API security | API routes used `auth` only and lacked tenant context, module subscription checks, and RBAC middleware. | Authenticated users could potentially access API functions outside their role/module entitlement. | Added `tenant.context`, `module.active:*`, and role gates to API route groups in `routes/api.php`. |
| High | Authorization defaults | Gates and FormRequest `authorize()` methods allowed access when no user was present. | Future route or reuse mistakes could become unauthenticated access paths. | Changed gate and HRM request authorization defaults to deny-by-default. |
| High | Payslip privacy | Payslip API allowed users with `payroll.payslip.view-own` to list all organization payslips. | Employee salary data could be exposed to other employees in the same tenant. | Filtered API payslip listing to the current employee unless the user can `payroll.view`. |
| High | File upload confidentiality | Employee documents, contracts, and advance evidence were stored on the public disk. | Sensitive HR, financial, and identity documents could be directly exposed via `/storage` if linked. | New sensitive uploads now use private `local` storage; downloads use controller authorization with private-first/public fallback for legacy files. |
| High | Backup execution | Super Admin backup action only recorded a queued row and did not create a backup artifact. | Operators could believe backups existed when no recoverable archive was created. | Added `backup:run`, private ZIP archives containing SQL dump/storage files/manifest, daily scheduling, retention pruning, and controller integration. |
| Medium | Pagination usability | Laravel Tailwind pagination rendered oversized SVG arrows in Bootstrap/AdminLTE pages. | Poor usability and unprofessional UI on paginated pages. | Set global Bootstrap 4 pagination and compact shared pagination CSS. |

## Remaining Risks

| Severity | Area | Problem | Business Impact | Recommended Fix |
| --- | --- | --- | --- | --- |
| Critical | Production environment | `.env` is still local: `APP_ENV=local`, `APP_DEBUG=true`, root DB user with blank password, `SESSION_ENCRYPT=false`, log mailer. | Debug data leakage, weak database security, insecure session storage, mail not delivered. | Create production `.env` with `APP_ENV=production`, `APP_DEBUG=false`, strong DB credentials, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, real mail, and rotated `APP_KEY`. |
| High | Backup and recovery operations | Local backup archives are now created and scheduled, but off-site storage, encryption-at-rest policy, restore drills, and RPO/RTO runbooks are not complete. | A server-level loss could still destroy local backups or leave recovery unproven. | Configure off-server backup replication, document restore procedure, run restore drills, and monitor scheduled backup success/failure. |
| High | Legacy sensitive files | Existing sensitive uploads may still reside under `storage/app/public`. | Previously uploaded HR/finance documents may remain publicly reachable. | Run a one-time migration moving `employee-documents`, `advance-documents`, and `contracts` from public to private storage; remove public access to sensitive paths. |
| High | Background operations | No scheduled commands for backups, session cleanup, subscription expiry, contract reminders, document expiry alerts, or queue supervision. | Missed compliance deadlines, stale billing/module status, operational drift. | Add scheduler entries, queue worker supervision, health checks, and alerting. |
| High | Two-factor authentication | UI stores `two_factor_enabled`, but login flow does not enforce a second factor. | False sense of security for privileged accounts. | Implement real TOTP/email/SMS challenge flow and require it for Super Admin/NGO Admin/Finance roles. |
| High | Account brute-force protection | Login records failed attempts but does not throttle attempts or auto-lock after repeated failures. | Credential stuffing and password guessing risk. | Add Laravel rate limiting to login and policy-based lockout/alerts. |
| Medium | Payroll accuracy | Payroll calculator supports fixed/percentage items but lacks jurisdiction-specific tax brackets, caps, exemptions, proration, arrears, currency rules, and approval segregation tests. | Incorrect payroll and statutory reporting exposure. | Formalize payroll rules, add calculation fixtures, approval separation controls, and finance sign-off tests. |
| Medium | Leave integrity | Leave balance increment/reversal is service-based but not protected with database-level idempotency or locking. | Double approval/reversal edge cases could corrupt balances under concurrency. | Add transactional row locks or idempotency markers for leave approval state transitions. |
| Medium | Database performance | Common queries filter by organization, status, dates, and employee; many are indexed, but additional composite indexes are needed for scale. | Slow dashboards and reports as data grows. | Add composite indexes for high-volume tables, e.g. `(organization_id, employee_id, date/status)` on attendance, leave, timesheets, payslips, documents, and advance tables. |
| Medium | Data integrity | Soft-deleted employees still participate in unique email/code constraints in some databases. | Rehiring or recreating employees may fail unexpectedly. | Use restore workflow or generated/partial unique indexes appropriate to the production DB. |
| Medium | File validation | Uploads validate extension and size, but no malware scanning or content disarm is present. | Malicious files could be stored and later downloaded by staff. | Add MIME/content validation, antivirus scanning, quarantine, and safe file naming/download headers. |
| Medium | API coverage | API routes now have middleware, but the automated suite mainly tests web flows. | API regressions could reach production unnoticed. | Add API feature tests for RBAC, module deactivation, tenant isolation, payslip own-only access, and validation errors. |
| Medium | Frontend responsiveness | Blade views include responsive classes, but no automated browser/screenshot pass was run in this audit. | Mobile/tablet usability regressions may remain. | Run Playwright or manual QA across desktop, tablet, and mobile for every major module. |
| Medium | Error handling and observability | Standard Laravel logging exists, but no production log aggregation, alerting, or exception monitoring is configured. | Failures may go unnoticed until users report them. | Add Sentry/Bugsnag or centralized logs, alert thresholds, and structured audit events for critical workflows. |
| Low | Technical debt | Demo/static project data remains as fallback content, and `.DS_Store` files exist under `app/`. | Confusing production data and repository hygiene issues. | Remove demo fallbacks for production tenants and delete OS metadata files from source control. |

## Security Assessment

Improved during audit. Web routes are tenant scoped and protected by gates/module middleware. API routes now align with tenant and role checks. Sensitive new document uploads now use private storage.

Remaining security blockers: production `.env` is unsafe, real 2FA is not implemented, login throttling is missing, existing public sensitive files need migration, and malware scanning is absent.

## Performance Assessment

Current performance is likely acceptable for demo/small tenant data. The code uses pagination and many organization filters. However, dashboard/report pages may become expensive with growth because several aggregate queries run per request and some high-volume tables need additional composite indexes.

Recommended before scale: query profiling on production-like data, composite indexes, cache stable dashboard metrics, and consider async report generation for large exports.

## Reliability and Recovery Assessment

Improved but not fully production ready. The app now has a real `backup:run` command, daily schedule, private archive creation, retention pruning, and test coverage. Remaining gaps are off-site replication, encryption/retention policy sign-off, restore drills, queue/scheduler supervision, and a disaster recovery runbook.

## Verification Performed

- `php artisan test`: passed, 72 tests, 507 assertions.
- PHP syntax checks passed for changed controllers/routes/providers.
- API route list generated successfully after middleware changes.
- Blade view cache cleared after pagination changes.
- `CACHE_STORE=array php artisan schedule:list`: confirmed daily `backup:run --type=Scheduled` at 02:00.

## Production Decision

Not Ready for Production.

Minimum go-live checklist:

1. Harden production environment variables and rotate secrets.
2. Configure backup off-site storage and complete restore testing.
3. Migrate legacy sensitive public uploads to private storage.
4. Add login throttling and real 2FA enforcement.
5. Add API security regression tests.
6. Run responsive browser QA on core workflows.
7. Add monitoring/alerting and operational runbooks.
