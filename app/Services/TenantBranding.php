<?php

namespace App\Services;

use App\Models\Organization;
use Illuminate\Support\Facades\Storage;

class TenantBranding
{
    public function forOrganization(?Organization $organization): array
    {
        $primaryColor = $this->color($organization?->primary_color, '#1f5f9e');
        $secondaryColor = $this->color($organization?->secondary_color, '#5d86bd');

        return [
            'organization' => $organization,
            'name' => $organization?->name ?? 'Organization',
            'address' => $organization?->address,
            'phone' => $organization?->phone,
            'email' => $organization?->contact_email,
            'website' => $organization?->website,
            'primary_color' => $primaryColor,
            'secondary_color' => $secondaryColor,
            'document_footer_text' => $organization?->document_footer_text,
            'logo_data_uri' => $this->imageDataUri($organization?->logo_path),
            'header_logo_data_uri' => $this->imageDataUri($organization?->document_header_logo_path ?: $organization?->logo_path),
            'footer_logo_data_uri' => $this->imageDataUri($organization?->footer_logo_path),
            'stamp_signature_data_uri' => $this->imageDataUri($organization?->stamp_signature_path),
            'contact_lines' => $this->contactLines($organization),
        ];
    }

    public function textLines(?Organization $organization): array
    {
        $branding = $this->forOrganization($organization);

        return array_values(array_filter([
            $branding['name'],
            $branding['address'],
            $branding['phone'] ? 'Phone: '.$branding['phone'] : null,
            $branding['email'] ? 'Email: '.$branding['email'] : null,
            $branding['website'] ? 'Website: '.$branding['website'] : null,
        ]));
    }

    private function contactLines(?Organization $organization): array
    {
        return array_values(array_filter([
            $organization?->address,
            $organization?->phone ? 'Phone: '.$organization->phone : null,
            $organization?->contact_email ? 'Email: '.$organization->contact_email : null,
            $organization?->website ? 'Website: '.$organization->website : null,
        ]));
    }

    private function imageDataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $mimeType = Storage::disk('local')->mimeType($path) ?: 'image/png';

        if (! str_starts_with($mimeType, 'image/')) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode(Storage::disk('local')->get($path));
    }

    private function color(?string $color, string $fallback): string
    {
        if (is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return strtolower($color);
        }

        return $fallback;
    }
}
