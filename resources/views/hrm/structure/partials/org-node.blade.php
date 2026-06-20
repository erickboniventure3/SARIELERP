<li>
    <div class="org-node-card">
        <strong>{{ $node['name'] }}</strong>
        <span>{{ $node['position'] }}</span>
        <small>{{ $node['department'] }} · {{ $node['code'] }}</small>
        <em class="badge badge-{{ $node['status'] === 'Active' ? 'success' : 'secondary' }}">{{ $node['status'] }}</em>
    </div>

    @if(! empty($node['children']))
        <ul>
            @foreach($node['children'] as $child)
                @include('hrm.structure.partials.org-node', ['node' => $child])
            @endforeach
        </ul>
    @endif
</li>
