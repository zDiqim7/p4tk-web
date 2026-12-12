<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('badge_label')->nullable();
            $table->json('option_schema')->nullable();
        });

        foreach ($this->categoryOptions() as $slug => $category) {
            DB::table('categories')
                ->where('slug', $slug)
                ->update([
                    'badge_label' => $category['badge_label'],
                    'option_schema' => json_encode($category['option_schema'], JSON_THROW_ON_ERROR),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn(['badge_label', 'option_schema']);
        });
    }

    /**
     * @return array<string, array{badge_label: ?string, option_schema: array<int, array<string, mixed>>}>
     */
    private function categoryOptions(): array
    {
        return [
            'biji-kopi' => [
                'badge_label' => 'Sangrai Segar',
                'option_schema' => [
                    [
                        'key' => 'grind_size',
                        'label' => 'Bentuk Gilingan',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            ['value' => 'whole_bean', 'label' => 'Biji Utuh'],
                            ['value' => 'coarse', 'label' => 'Kasar'],
                            ['value' => 'fine', 'label' => 'Halus'],
                        ],
                    ],
                    [
                        'key' => 'pack_size',
                        'label' => 'Ukuran Kemasan',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            ['value' => '250g', 'label' => '250 g'],
                            ['value' => '1kg', 'label' => '1 kg'],
                        ],
                    ],
                ],
            ],
            'minuman' => [
                'badge_label' => 'Seduhan Segar',
                'option_schema' => [
                    [
                        'key' => 'temperature',
                        'label' => 'Suhu',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            ['value' => 'hot', 'label' => 'Panas'],
                            ['value' => 'cold', 'label' => 'Dingin'],
                        ],
                    ],
                    [
                        'key' => 'sugar_level',
                        'label' => 'Tingkat Gula',
                        'type' => 'select',
                        'required' => true,
                        'default' => 'regular',
                        'options' => [
                            ['value' => 'none', 'label' => 'Tanpa Gula'],
                            ['value' => 'low', 'label' => 'Sedikit'],
                            ['value' => 'regular', 'label' => 'Normal'],
                            ['value' => 'high', 'label' => 'Manis'],
                        ],
                    ],
                    [
                        'key' => 'add_ons',
                        'label' => 'Tambahan',
                        'type' => 'checkbox',
                        'required' => false,
                        'options' => [
                            ['value' => 'extra_shot', 'label' => 'Shot Ekstra', 'price' => 8000],
                            ['value' => 'oat_milk', 'label' => 'Susu Oat', 'price' => 7000],
                            ['value' => 'extra_topping', 'label' => 'Topping Ekstra', 'price' => 5000],
                        ],
                    ],
                ],
            ],
            'makanan' => [
                'badge_label' => 'Siap Saji',
                'option_schema' => [
                    [
                        'key' => 'serving_note',
                        'label' => 'Catatan Penyajian',
                        'type' => 'textarea',
                        'required' => false,
                        'max' => 160,
                    ],
                ],
            ],
            'camilan' => [
                'badge_label' => 'Baru Dipanggang',
                'option_schema' => [
                    [
                        'key' => 'serving_note',
                        'label' => 'Catatan Penyajian',
                        'type' => 'textarea',
                        'required' => false,
                        'max' => 160,
                    ],
                ],
            ],
            'merchandise' => [
                'badge_label' => null,
                'option_schema' => [
                    [
                        'key' => 'size',
                        'label' => 'Ukuran',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            ['value' => 's', 'label' => 'S'],
                            ['value' => 'm', 'label' => 'M'],
                            ['value' => 'l', 'label' => 'L'],
                            ['value' => 'xl', 'label' => 'XL'],
                        ],
                    ],
                ],
            ],
        ];
    }
};
