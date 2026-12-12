<?php

namespace Tests\Feature\Admin;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_business_contact_and_social_links(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Bisnis')
            ->assertSee('halo@kopisthetics.id');

        $this->put(route('admin.settings.update'), [
            'business_name' => 'Kopisthetics Demo',
            'footer_description' => 'Katalog dan pemesanan bisnis.',
            'phone' => '+62 89523500198',
            'whatsapp_url' => 'https://wa.me/6289523500198',
            'email' => 'demo@kopisthetics.id',
            'address' => 'Jakarta Timur, Indonesia',
            'maps_url' => 'https://maps.google.com/?q=Jakarta+Timur',
            'social_links' => [
                'facebook' => 'https://facebook.com/',
                'youtube' => '',
                'twitter' => '',
                'github' => '',
            ],
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('business_settings', [
            'business_name' => 'Kopisthetics Demo',
            'email' => 'demo@kopisthetics.id',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kopisthetics Demo')
            ->assertSee('href="https://facebook.com/"', false);
    }

    public function test_blank_contact_and_social_urls_remove_their_public_links(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'business_name' => 'Kopisthetics',
                'footer_description' => 'Deskripsi bisnis.',
                'phone' => '',
                'whatsapp_url' => '',
                'email' => '',
                'address' => '',
                'maps_url' => '',
                'social_links' => [
                    'facebook' => '',
                    'youtube' => '',
                    'twitter' => '',
                    'github' => '',
                ],
            ])->assertRedirect(route('admin.settings.edit'));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('tel:', false)
            ->assertDontSee('mailto:', false)
            ->assertDontSee('Buka WhatsApp')
            ->assertDontSee('Buka Google Maps')
            ->assertDontSee('aria-label="Media sosial"', false)
            ->assertDontSee('href="#"', false);

        $this->assertNull(BusinessSetting::query()->firstOrFail()->phone);
    }

    public function test_only_admins_can_open_or_update_business_settings(): void
    {
        $this->get(route('admin.settings.edit'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.settings.edit'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->put(route('admin.settings.update'), [
                'business_name' => 'Tidak Diizinkan',
                'footer_description' => 'Ubah ditolak.',
            ])
            ->assertForbidden();
    }
}
