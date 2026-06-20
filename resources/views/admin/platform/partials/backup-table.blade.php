<div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>Type</th><th>Status</th><th>Size</th><th>Finished</th></tr></thead>
        <tbody>
            @forelse($backups as $backup)
                <tr>
                    <td>{{ $backup->backup_type }}</td>
                    <td><span class="badge badge-{{ $backup->status === 'Completed' ? 'success' : ($backup->status === 'Failed' ? 'danger' : 'warning') }}">{{ $backup->status }}</span></td>
                    <td>{{ number_format($backup->size_bytes / 1024 / 1024, 1) }} MB</td>
                    <td>{{ $backup->finished_at?->format('M d, H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No backups recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
