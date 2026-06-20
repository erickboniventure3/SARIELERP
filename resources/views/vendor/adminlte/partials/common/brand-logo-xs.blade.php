@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

@php
    $dashboard_url = View::getSection('dashboard_url') ?? config('adminlte.dashboard_url', 'home');

    if (config('adminlte.use_route_url', false)) {
        $dashboard_url = $dashboard_url ? route($dashboard_url) : '';
    } else {
        $dashboard_url = $dashboard_url ? url($dashboard_url) : '';
    }

    $user = auth()->user();
    $tenantBranding = null;

    if ($user && $user->role !== 'Super Admin' && $user->organization) {
        $tenantBranding = app(\App\Services\TenantBranding::class)->forOrganization($user->organization);
    }
@endphp

<a href="{{ $dashboard_url }}"
    @if($layoutHelper->isLayoutTopnavEnabled())
        class="navbar-brand {{ config('adminlte.classes_brand') }}"
    @else
        class="brand-link {{ config('adminlte.classes_brand') }}"
    @endif>

    @if($tenantBranding)
        @if($tenantBranding['logo_data_uri'])
            <img src="{{ $tenantBranding['logo_data_uri'] }}"
                 alt="{{ $tenantBranding['name'] }} Logo"
                 class="{{ config('adminlte.logo_img_class', 'brand-image img-circle elevation-3') }}"
                 style="opacity:.95; background:#fff; object-fit:contain;">
        @else
            <span class="{{ config('adminlte.logo_img_class', 'brand-image img-circle elevation-3') }}"
                  style="align-items:center; background:{{ $tenantBranding['primary_color'] }}; color:#fff; display:inline-flex; font-weight:700; height:34px; justify-content:center; opacity:.95; width:34px;">
                {{ strtoupper(mb_substr($tenantBranding['name'], 0, 1)) }}
            </span>
        @endif

        <span class="brand-text font-weight-light {{ config('adminlte.classes_brand_text') }}"
              title="{{ $tenantBranding['name'] }}"
              style="display:inline-block; max-width:165px; overflow:hidden; text-overflow:ellipsis; vertical-align:middle; white-space:nowrap;">
            {{ $tenantBranding['name'] }}
        </span>
    @else
        <img src="{{ asset(config('adminlte.logo_img', 'vendor/adminlte/dist/img/AdminLTELogo.png')) }}"
             alt="{{ config('adminlte.logo_img_alt', 'AdminLTE') }}"
             class="{{ config('adminlte.logo_img_class', 'brand-image img-circle elevation-3') }}"
             style="opacity:.8">

        <span class="brand-text font-weight-light {{ config('adminlte.classes_brand_text') }}">
            {!! config('adminlte.logo', '<b>Admin</b>LTE') !!}
        </span>
    @endif

</a>
