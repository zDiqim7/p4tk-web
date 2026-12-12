<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'business_name',
    'footer_description',
    'phone',
    'whatsapp_url',
    'email',
    'address',
    'maps_url',
    'social_links',
])]
class BusinessSetting extends Model
{
    protected function casts(): array
    {
        return [
            'social_links' => 'array',
        ];
    }
}
