<?php

namespace Tests\Feature;

use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_stores_only_columns_supported_by_contacts_table(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Dewi Buyer',
            'email' => 'dewi@example.test',
            'subject' => 'Pertanyaan menu',
            'message' => 'Apakah menu tersedia untuk dibawa pulang?',
        ])->assertRedirect(route('home').'#kontak');

        $this->assertDatabaseHas('contacts', [
            'name' => 'Dewi Buyer',
            'email' => 'dewi@example.test',
            'subject' => 'Pertanyaan menu',
            'message' => 'Apakah menu tersedia untuk dibawa pulang?',
            'is_read' => false,
        ]);
        $this->assertSame(1, Contact::query()->count());
    }

    public function test_contact_form_rejects_invalid_input_without_saving(): void
    {
        $this->from(route('home'))
            ->post(route('contact.store'), [
                'name' => '',
                'email' => 'not-an-email',
                'message' => '',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertSame(0, Contact::query()->count());
    }

    public function test_contact_post_is_limited_to_five_requests_per_minute(): void
    {
        $payload = [
            'name' => 'Dewi Buyer',
            'email' => 'dewi@example.test',
            'subject' => 'Pertanyaan',
            'message' => 'Pesan valid untuk pengujian rate limit.',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('contact.store'), $payload)
                ->assertRedirect(route('home').'#kontak');
        }

        $this->post(route('contact.store'), $payload)->assertTooManyRequests();
        $this->assertSame(5, Contact::query()->count());
    }
}
