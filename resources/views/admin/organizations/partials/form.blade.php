@php($organization = $organization ?? null)

<div class="row">
    <div class="col-lg-4">
        <x-adminlte-input name="name" label="Organization Name" value="{{ old('name', $organization?->name) }}" required/>
    </div>
    <div class="col-lg-3">
        <x-adminlte-input name="slug" label="Slug" value="{{ old('slug', $organization?->slug) }}" placeholder="auto-generated if blank"/>
    </div>
    <div class="col-lg-3">
        <x-adminlte-input name="contact_email" label="Contact Email" type="email" value="{{ old('contact_email', $organization?->contact_email) }}"/>
    </div>
    <div class="col-lg-2">
        <x-adminlte-input name="phone" label="Phone" value="{{ old('phone', $organization?->phone) }}"/>
    </div>
    <div class="col-lg-3">
        <x-adminlte-select name="plan" label="Plan" required>
            @foreach($plans as $plan)
                <option value="{{ $plan }}" @selected(old('plan', $organization?->plan ?? 'Starter') === $plan)>{{ $plan }}</option>
            @endforeach
        </x-adminlte-select>
    </div>
    <div class="col-lg-3">
        <x-adminlte-select name="subscription_status" label="Subscription" required>
            @foreach($subscriptionStatuses as $status)
                <option value="{{ $status }}" @selected(old('subscription_status', $organization?->subscription_status ?? 'Trial') === $status)>{{ $status }}</option>
            @endforeach
        </x-adminlte-select>
    </div>
    <div class="col-lg-3">
        <x-adminlte-select name="billing_status" label="Billing" required>
            @foreach($billingStatuses as $status)
                <option value="{{ $status }}" @selected(old('billing_status', $organization?->billing_status ?? 'Current') === $status)>{{ $status }}</option>
            @endforeach
        </x-adminlte-select>
    </div>
    <div class="col-lg-3">
        <x-adminlte-input name="subscription_ends_at" label="Subscription Ends" type="date" value="{{ old('subscription_ends_at', $organization?->subscription_ends_at?->toDateString()) }}"/>
    </div>
</div>
