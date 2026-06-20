@extends('adminlte::page')

@section('title', 'Security & Audit')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Security & Audit</h1>
            <span class="text-muted">Login monitoring, suspicious activity, audit review, and account controls</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            <a href="{{ route('admin.platform.users') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-users-cog mr-1"></i> User Controls
            </a>
            <a href="{{ route('admin.platform.reports') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-chart-line mr-1"></i> Audit Reports
            </a>
        </div>
    </div>
@stop

@section('content')
    @if(session('success'))
        <x-adminlte-alert theme="success" title="Done" dismissable>{{ session('success') }}</x-adminlte-alert>
    @endif

    <div class="row">
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Suspicious Events" text="{{ $summary['suspicious'] }}" icon="fas fa-user-secret" theme="danger"/></div>
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Failed Logins" text="{{ $summary['failedLogins'] }}" icon="fas fa-ban" theme="warning"/></div>
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Audit Events" text="{{ $summary['auditEvents'] }}" icon="fas fa-clipboard-list" theme="info"/></div>
        <div class="col-md-3 col-sm-6"><x-adminlte-info-box title="Active Users" text="{{ $summary['activeUsers'] }}" icon="fas fa-users" theme="success"/></div>
    </div>

    <x-adminlte-card title="Login Activities" icon="fas fa-sign-in-alt" theme="primary">
        <div class="row mb-3">
            <div class="col-md-4 mb-2 mb-md-0">
                <select class="form-control" aria-label="Login status">
                    <option>All statuses</option>
                    <option>Successful</option>
                    <option>Failed</option>
                </select>
            </div>
            <div class="col-md-4 mb-2 mb-md-0">
                <select class="form-control" aria-label="Login risk">
                    <option>All risk levels</option>
                    <option>Suspicious</option>
                    <option>Normal</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="button" class="btn btn-primary btn-block">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Organization</th>
                        <th>IP</th>
                        <th>Status</th>
                        <th>Risk</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loginActivities as $login)
                        <tr>
                            <td>
                                <strong>{{ $login->email }}</strong>
                                <div class="text-muted small">{{ $login->user_agent ? \Illuminate\Support\Str::limit($login->user_agent, 42) : 'Unknown device' }}</div>
                            </td>
                            <td>{{ $login->organization?->name ?? 'Platform' }}</td>
                            <td><code>{{ $login->ip_address }}</code></td>
                            <td><span class="badge badge-{{ $login->status === 'Successful' ? 'success' : 'danger' }}">{{ $login->status }}</span></td>
                            <td><span class="badge badge-{{ $login->is_suspicious ? 'danger' : 'secondary' }}">{{ $login->is_suspicious ? 'Suspicious' : 'Normal' }}</span></td>
                            <td>{{ $login->logged_in_at?->format('M d, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No login activity.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($loginActivities->hasPages())<div class="mt-3">{{ $loginActivities->links() }}</div>@endif
    </x-adminlte-card>

    <x-adminlte-card title="Audit Trail" icon="fas fa-history" theme="info">
        <div class="row mb-3">
            <div class="col-md-5 mb-2 mb-md-0">
                <select class="form-control" aria-label="Audit organization">
                    <option>All organizations</option>
                    @foreach($auditLogs->pluck('organization.name')->filter()->unique() as $organizationName)
                        <option>{{ $organizationName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 mb-2 mb-md-0">
                <select class="form-control" aria-label="Audit action">
                    <option>All actions</option>
                    @foreach($auditLogs->pluck('action')->filter()->unique() as $action)
                        <option>{{ str_replace('.', ' ', $action) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-info btn-block">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Organization</th>
                        <th>User</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $audit)
                        <tr>
                            <td><strong>{{ str_replace('.', ' ', $audit->action) }}</strong></td>
                            <td>{{ $audit->organization?->name ?? 'Platform' }}</td>
                            <td>{{ $audit->user_id ?: 'System' }}</td>
                            <td>{{ $audit->created_at->format('M d, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No audit logs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-adminlte-card>
@stop
