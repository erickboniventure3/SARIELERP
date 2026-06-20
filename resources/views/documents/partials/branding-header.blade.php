@php($branding = $branding ?? app(\App\Services\TenantBranding::class)->forOrganization(auth()->user()?->organization))
@php($documentTitle = $documentTitle ?? 'Document')
@php($documentReference = $documentReference ?? null)

<div class="tenant-document-header mb-4 pb-3" style="border-bottom: 4px solid {{ $branding['primary_color'] }};">
    <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            @if($branding['header_logo_data_uri'])
                <img src="{{ $branding['header_logo_data_uri'] }}" alt="{{ $branding['name'] }} logo" style="max-height: 72px; max-width: 180px;" class="mr-3">
            @endif
            <div>
                <h2 class="mb-1" style="color: {{ $branding['primary_color'] }};">{{ $branding['name'] }}</h2>
                @foreach($branding['contact_lines'] as $line)
                    <div class="small text-muted">{{ $line }}</div>
                @endforeach
            </div>
        </div>
        <div class="text-right">
            <div class="text-uppercase small text-muted">Document</div>
            <strong>{{ $documentTitle }}</strong>
            @if($documentReference)
                <div class="small text-muted">{{ $documentReference }}</div>
            @endif
        </div>
    </div>
</div>
