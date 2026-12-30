@extends('admin.layout')
@section('title', 'Company details')
@section('content')
    <form class="listing-editor company-editor" method="post" action="{{ route('admin.company.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <section class="request-form listing-editor-details" aria-labelledby="company-contact-title">
            <h2 id="company-contact-title">Public contact information</h2>
            <p class="admin-field-help">Facebook and WhatsApp also appear in the public footer.</p>
            <label>Email address
                <input name="email" type="email" maxlength="254" autocomplete="email" value="{{ old('email', $company->email) }}">
            </label>
            <label>Address
                <textarea name="address" rows="3" maxlength="1000" autocomplete="street-address">{{ old('address', $company->address) }}</textarea>
            </label>
            <label>Phone numbers
                <textarea name="phones" rows="4" maxlength="500" aria-describedby="company-phone-help">{{ old('phones', implode("\n", json_decode($company->phones, true))) }}</textarea>
            </label>
            <p class="admin-field-help" id="company-phone-help">Enter one phone number per line.</p>
            <label>Facebook page URL
                <input name="facebook_url" type="url" maxlength="500" placeholder="https://www.facebook.com/your-page" value="{{ old('facebook_url', $company->facebook_url) }}">
            </label>
            <label>WhatsApp number
                <input name="whatsapp_number" type="tel" maxlength="40" placeholder="e.g. +880 1712 345678" value="{{ old('whatsapp_number', $company->whatsapp_number) }}" aria-describedby="company-whatsapp-help">
            </label>
            <p class="admin-field-help" id="company-whatsapp-help">Include the country code and drop the leading zero from the local number.</p>
        </section>

        <section class="request-form listing-editor-media" aria-labelledby="company-logo-title">
            <h2 id="company-logo-title">Company logo</h2>
            <p>Your logo appears in the public site’s header and footer.</p>
            <label class="listing-upload company-logo-upload" data-image-upload="1">
                <span class="listing-upload-frame">
                    <img data-photo-preview @if ($company->logo_mime) src="{{ route('company.logo') }}" @else hidden @endif alt="Company logo preview">
                    <span data-photo-placeholder @if ($company->logo_mime) hidden @endif>Logo preview</span>
                </span>
                <span class="outline">{{ $company->logo_mime ? 'Replace logo' : 'Choose logo' }}</span>
                <input name="logo" type="file" accept="image/png,image/jpeg,image/webp" aria-describedby="company-logo-help">
            </label>
            <p id="company-logo-help">PNG, JPEG or WebP. Maximum 1 MB.</p>
            <p class="listing-upload-status" data-photo-status role="status"></p>
            @if ($company->logo_mime)
                <label class="admin-checkbox"><input name="remove_logo" type="checkbox" value="1" @checked(old('remove_logo'))> Remove current logo</label>
            @endif
        </section>

        <div class="listing-editor-actions admin-actions">
            <button class="button">Save company details</button>
        </div>
    </form>
@endsection
