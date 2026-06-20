@extends('adminlte::page')

@section('title', 'Organization Branding')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Organization Branding</h1>
            <span class="text-muted">Tenant logos, colors, contacts, and document footer settings</span>
        </div>
        <a href="{{ route('organization.subscription.show') }}" class="btn btn-outline-secondary btn-sm mt-2 mt-sm-0">
            <i class="fas fa-arrow-left mr-1"></i> Subscription
        </a>
    </div>
@stop

@section('content')
    @if(session('success'))
        <x-adminlte-alert theme="success" title="Done" dismissable>
            {{ session('success') }}
        </x-adminlte-alert>
    @endif

    @if($errors->any())
        <x-adminlte-alert theme="danger" title="Please review branding details" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <form method="POST" action="{{ route('organization.branding.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-lg-7">
                <x-adminlte-card title="Brand Profile" icon="fas fa-palette" theme="primary">
                    <div class="row">
                        <div class="col-md-6">
                            <x-adminlte-input name="name" label="Organization Name" value="{{ old('name', $organization->name) }}" required/>
                        </div>
                        <div class="col-md-6">
                            <x-adminlte-input name="contact_email" label="Email" type="email" value="{{ old('contact_email', $organization->contact_email) }}"/>
                        </div>
                        <div class="col-md-6">
                            <x-adminlte-input name="phone" label="Phone Number" value="{{ old('phone', $organization->phone) }}"/>
                        </div>
                        <div class="col-md-6">
                            <x-adminlte-input name="website" label="Website" type="url" value="{{ old('website', $organization->website) }}" placeholder="https://example.org"/>
                        </div>
                        <div class="col-md-6">
                            <x-adminlte-input name="primary_color" label="Primary Color" type="color" value="{{ old('primary_color', $organization->primary_color ?: '#1f5f9e') }}"/>
                        </div>
                        <div class="col-md-6">
                            <x-adminlte-input name="secondary_color" label="Secondary Color" type="color" value="{{ old('secondary_color', $organization->secondary_color ?: '#5d86bd') }}"/>
                        </div>
                        <div class="col-12">
                            <x-adminlte-textarea name="address" label="Address" rows="3">{{ old('address', $organization->address) }}</x-adminlte-textarea>
                        </div>
                        <div class="col-12">
                            <x-adminlte-textarea name="document_footer_text" label="Document Footer Text" rows="3">{{ old('document_footer_text', $organization->document_footer_text) }}</x-adminlte-textarea>
                        </div>
                    </div>
                </x-adminlte-card>

                <x-adminlte-card title="Images" icon="fas fa-images" theme="info">
                    <div class="row">
                        @foreach([
                            'logo' => ['label' => 'Organization Logo', 'path' => $organization->logo_path],
                            'document_header_logo' => ['label' => 'Document Header Logo', 'path' => $organization->document_header_logo_path],
                            'footer_logo' => ['label' => 'Footer Logo', 'path' => $organization->footer_logo_path],
                            'stamp_signature' => ['label' => 'Official Stamp / Signature', 'path' => $organization->stamp_signature_path],
                        ] as $field => $image)
                            <div class="col-md-6 mb-3">
                                <x-adminlte-input-file name="{{ $field }}" label="{{ $image['label'] }}" placeholder="Choose image">
                                    <x-slot name="prependSlot">
                                        <div class="input-group-text"><i class="fas fa-image"></i></div>
                                    </x-slot>
                                </x-adminlte-input-file>
                                @if($image['path'])
                                    <div class="custom-control custom-checkbox">
                                        <input class="custom-control-input" type="checkbox" id="remove-{{ $field }}" name="remove_images[]" value="{{ $field }}">
                                        <label for="remove-{{ $field }}" class="custom-control-label">Remove current image</label>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Save Branding
                    </button>
                </x-adminlte-card>
            </div>

            <div class="col-lg-5">
                <x-adminlte-card title="Document Preview" icon="fas fa-file-alt" theme="light">
                    @include('documents.partials.branding-header', ['branding' => $branding, 'documentTitle' => 'Sample Tenant Document', 'documentReference' => 'PREVIEW-001'])
                    <div class="border rounded p-3 my-3">
                        <div class="small text-muted text-uppercase">Prepared for</div>
                        <strong>Sample Employee</strong>
                        <div class="mt-3">Tenant documents use these colors, contact details, logos, and footer text.</div>
                    </div>
                    @include('documents.partials.branding-footer', ['branding' => $branding])
                </x-adminlte-card>
            </div>
        </div>
    </form>
@stop
