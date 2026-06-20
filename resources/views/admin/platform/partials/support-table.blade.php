<div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>Ticket</th><th>Organization</th><th>Priority</th><th>Status</th><th>Updated</th><th class="text-right">Action</th></tr></thead>
        <tbody>
            @forelse($tickets as $ticket)
                <tr>
                    <td><strong>{{ $ticket->ticket_number }}</strong><div class="text-muted small">{{ $ticket->subject }}</div></td>
                    <td>{{ $ticket->organization?->name ?? 'Platform' }}</td>
                    <td><span class="badge badge-{{ in_array($ticket->priority, ['High', 'Urgent'], true) ? 'danger' : 'info' }}">{{ $ticket->priority }}</span></td>
                    <td>{{ $ticket->status }}</td>
                    <td>{{ $ticket->last_activity_at?->diffForHumans() }}</td>
                    <td class="text-right">
                        <form method="POST" action="{{ route('admin.platform.tickets.update', $ticket) }}" class="form-inline justify-content-end">
                            @csrf
                            @method('PUT')
                            <select name="status" class="form-control form-control-sm mr-1">
                                @foreach(['Open', 'In Progress', 'Waiting on Tenant', 'Resolved', 'Closed'] as $status)
                                    <option value="{{ $status }}" @selected($ticket->status === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="assigned_to" class="form-control form-control-sm mr-1" value="{{ $ticket->assigned_to }}" placeholder="Assignee">
                            <button type="submit" class="btn btn-xs btn-outline-primary"><i class="fas fa-save"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No support tickets.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
