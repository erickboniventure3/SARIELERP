<div class="list-group list-group-flush">
    @forelse($items as $item)
        <div class="list-group-item px-0">
            <div class="d-flex justify-content-between">
                <strong>{{ $item->name }}</strong>
                <span class="badge badge-{{ $theme }}">{{ number_format((float) $item->amount, 2) }}</span>
            </div>
            <div class="text-muted small">
                {{ $item->employee->full_name ?? 'Unknown employee' }} &middot; {{ $item->type }}
                @if($item->is_recurring)
                    &middot; recurring
                @endif
            </div>
            <form method="POST" action="{{ route($deleteRoute, $item) }}" class="mt-2" onsubmit="return confirm('Remove this item?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-xs btn-outline-danger" type="submit">
                    <i class="fas fa-trash"></i> Remove
                </button>
            </form>
        </div>
    @empty
        <div class="text-center text-muted py-3">No items found.</div>
    @endforelse
</div>
