@php($branding = $branding ?? app(\App\Services\TenantBranding::class)->forOrganization(auth()->user()?->organization))

<div class="tenant-document-footer mt-4 pt-3 d-flex align-items-center justify-content-between" style="border-top: 2px solid {{ $branding['secondary_color'] }};">
    <div class="small text-muted">
        {{ $branding['document_footer_text'] ?: $branding['name'] }}
    </div>
    @if($branding['footer_logo_data_uri'])
        <img src="{{ $branding['footer_logo_data_uri'] }}" alt="{{ $branding['name'] }} footer logo" style="max-height: 44px; max-width: 140px;">
    @endif
</div>
