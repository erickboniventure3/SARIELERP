<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Models\Organization;
use App\Services\TenantBranding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationBrandingController extends Controller
{
    use ResolvesOrganization;

    private const IMAGE_FIELDS = [
        'logo' => 'logo_path',
        'document_header_logo' => 'document_header_logo_path',
        'footer_logo' => 'footer_logo_path',
        'stamp_signature' => 'stamp_signature_path',
    ];

    public function show(Request $request, TenantBranding $tenantBranding): View
    {
        $organization = Organization::query()->findOrFail($this->organizationId($request));

        return view('organization.branding', [
            'organization' => $organization,
            'branding' => $tenantBranding->forOrganization($organization),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = Organization::query()->findOrFail($this->organizationId($request));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'document_footer_text' => ['nullable', 'string', 'max:1000'],
            'remove_images' => ['array'],
            'remove_images.*' => [Rule::in(array_keys(self::IMAGE_FIELDS))],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'document_header_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'footer_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'stamp_signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $organization->fill([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'website' => $validated['website'] ?? null,
            'primary_color' => $validated['primary_color'] ?? null,
            'secondary_color' => $validated['secondary_color'] ?? null,
            'document_footer_text' => $validated['document_footer_text'] ?? null,
        ]);

        foreach ($validated['remove_images'] ?? [] as $field) {
            $column = self::IMAGE_FIELDS[$field];
            $this->deleteBrandingFile($organization->{$column});
            $organization->{$column} = null;
        }

        foreach (self::IMAGE_FIELDS as $input => $column) {
            if (! $request->hasFile($input)) {
                continue;
            }

            $this->deleteBrandingFile($organization->{$column});
            $organization->{$column} = $request->file($input)->store(
                'tenant-branding/'.$organization->id,
                'local'
            );
        }

        $organization->save();

        return redirect()
            ->route('organization.branding.show')
            ->with('success', 'Organization branding updated successfully.');
    }

    private function deleteBrandingFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'tenant-branding/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
