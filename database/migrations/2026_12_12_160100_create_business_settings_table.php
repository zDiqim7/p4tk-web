<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('business_name');
            $table->text('footer_description');
            $table->string('phone')->nullable();
            $table->string('whatsapp_url')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('maps_url')->nullable();
            $table->json('social_links')->nullable();
            $table->timestamps();
        });

        DB::table('business_settings')->insertOrIgnore([
            'id' => 1,
            'business_name' => 'Kopisthetics',
            'footer_description' => 'Sistem katalog digital dan pemesanan online untuk operasional bisnis modern.',
            'phone' => '+62 89523500198',
            'whatsapp_url' => 'https://wa.me/6289523500198',
            'email' => 'halo@kopisthetics.id',
            'address' => 'Jakarta Timur, Indonesia',
            'maps_url' => 'https://maps.google.com/?q=Jakarta+Timur',
            'social_links' => json_encode([], JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('business_settings');
    }
};
