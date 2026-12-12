<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'footer_description' => ['required', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{6,30}$/'],
            'whatsapp_url' => ['nullable', 'url', 'starts_with:https://wa.me/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'maps_url' => ['nullable', 'url', 'starts_with:https://maps.google.com/'],
            'social_links' => ['nullable', 'array:facebook,youtube,twitter,github'],
            'social_links.facebook' => ['nullable', 'url', 'starts_with:https://'],
            'social_links.youtube' => ['nullable', 'url', 'starts_with:https://'],
            'social_links.twitter' => ['nullable', 'url', 'starts_with:https://'],
            'social_links.github' => ['nullable', 'url', 'starts_with:https://'],
        ];
    }
}
