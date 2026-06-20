@extends('adminlte::page')

@section('title', 'System & Backups')

@include('partials.ui-polish')

@section('content_header')
    <h1 class="m-0">System & Backups</h1>
    <span class="text-muted">Global settings, support, health, backup schedules, and disaster recovery status</span>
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
        <div class="col-lg-5">
            <x-adminlte-card title="Global Settings" icon="fas fa-sliders-h" theme="primary">
                <form method="POST" action="{{ route('admin.platform.settings.update') }}">
                    @csrf
                    @method('PUT')
                    @forelse($settings as $group => $items)
                        <h6 class="text-uppercase text-muted mt-2">{{ $group }}</h6>
                        @foreach($items as $setting)
                            <x-adminlte-input name="settings[{{ $setting->id }}]" label="{{ str_replace('_', ' ', $setting->key) }}" value="{{ $setting->value }}" type="{{ $setting->is_secret ? 'password' : 'text' }}"/>
                        @endforeach
                    @empty
                        <div class="text-muted py-3">No platform settings configured.</div>
                    @endforelse
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save Settings</button>
                </form>
            </x-adminlte-card>
        </div>
        <div class="col-lg-7">
            <x-adminlte-card title="Support Tickets" icon="fas fa-life-ring" theme="warning">
                @include('admin.platform.partials.support-table', ['tickets' => $tickets])
            </x-adminlte-card>
            <x-adminlte-card title="Backup Runs" icon="fas fa-database" theme="success">
                <button type="button" class="btn btn-success btn-sm mb-3" data-toggle="collapse" data-target="#manual-backup-panel">
                    <i class="fas fa-plus mr-1"></i> Trigger Manual Backup
                </button>
                <div class="collapse mb-3" id="manual-backup-panel">
                    <form method="POST" action="{{ route('admin.platform.backups.store') }}">
                        @csrf
                        <x-adminlte-textarea name="notes" label="Notes" placeholder="Reason or scope for this backup request">{{ old('notes') }}</x-adminlte-textarea>
                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-play mr-1"></i> Queue Backup</button>
                    </form>
                </div>
                @include('admin.platform.partials.backup-table', ['backups' => $backups])
            </x-adminlte-card>
        </div>
    </div>

    <x-adminlte-card title="Platform Usage" icon="fas fa-chart-bar" theme="info">
        <div class="row">
            <div class="col-md-4">
                <x-adminlte-info-box title="Organizations" text="{{ $usage['organizations'] }}" icon="fas fa-building" theme="info"/>
            </div>
            <div class="col-md-4">
                <x-adminlte-info-box title="Active Module Access" text="{{ $usage['activeModules'] }}" icon="fas fa-puzzle-piece" theme="success"/>
            </div>
            <div class="col-md-4">
                <x-adminlte-info-box title="Support Tickets" text="{{ $usage['supportTickets'] }}" icon="fas fa-life-ring" theme="warning"/>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Role</th><th class="text-right">Users</th></tr></thead>
                        <tbody>
                            @foreach($usage['usersByRole'] as $role => $total)
                                <tr><td>{{ $role }}</td><td class="text-right">{{ $total }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-adminlte-card>
@stop
