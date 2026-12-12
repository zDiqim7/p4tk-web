@extends('admin.layout')

@section('title', 'Pengaturan Bisnis')

@section('content')
    <header class="admin-page-heading">
        <div>
            <p class="admin-eyebrow">Identitas bisnis</p>
            <h1>Pengaturan Bisnis</h1>
        </div>
    </header>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <p>Periksa data yang ditandai sebelum menyimpan.</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $socialLinks = old('social_links', $settings->social_links ?? []);
    @endphp

    <form class="admin-settings-form" method="POST" action="{{ route('admin.settings.update') }}" data-submit-once>
        @csrf
        @method('PUT')

        <div class="admin-form-grid">
            <div class="admin-field">
                <label for="business-name">Nama bisnis</label>
                <input id="business-name" name="business_name" value="{{ old('business_name', $settings->business_name) }}" maxlength="255" required>
                @error('business_name') <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="admin-field">
                <label for="business-email">Email</label>
                <input id="business-email" name="email" type="email" value="{{ old('email', $settings->email) }}" maxlength="255">
                @error('email') <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="admin-field admin-field-wide">
                <label for="footer-description">Deskripsi footer</label>
                <textarea id="footer-description" name="footer_description" maxlength="1000" required>{{ old('footer_description', $settings->footer_description) }}</textarea>
                @error('footer_description') <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="admin-field">
                <label for="business-phone">Telepon</label>
                <input id="business-phone" name="phone" type="tel" value="{{ old('phone', $settings->phone) }}" maxlength="30">
                @error('phone') <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="admin-field">
                <label for="business-whatsapp">Tautan WhatsApp</label>
                <input id="business-whatsapp" name="whatsapp_url" type="url" value="{{ old('whatsapp_url', $settings->whatsapp_url) }}">
                @error('whatsapp_url') <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="admin-field">
                <label for="business-address">Alamat</label>
                <input id="business-address" name="address" value="{{ old('address', $settings->address) }}" maxlength="255">
                @error('address') <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="admin-field">
                <label for="business-maps">Tautan Google Maps</label>
                <input id="business-maps" name="maps_url" type="url" value="{{ old('maps_url', $settings->maps_url) }}">
                @error('maps_url') <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <fieldset class="admin-social-fields">
            <legend>Tautan media sosial</legend>
            @foreach (['facebook' => 'Facebook', 'youtube' => 'YouTube', 'twitter' => 'Twitter', 'github' => 'GitHub'] as $platform => $label)
                <div class="admin-field">
                    <label for="social-{{ $platform }}">{{ $label }}</label>
                    <input
                        id="social-{{ $platform }}"
                        name="social_links[{{ $platform }}]"
                        type="url"
                        value="{{ $socialLinks[$platform] ?? '' }}"
                    >
                    @error('social_links.'.$platform) <p class="admin-field-error" role="alert">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </fieldset>

        <p class="form-submit-status" data-submit-status role="status" aria-live="polite"></p>
        <button class="admin-button admin-button-primary" type="submit">Simpan Pengaturan</button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/form-submit.js') }}" defer></script>
@endpush
