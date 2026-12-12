<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->categories() as $slug => $categoryData) {
            Category::updateOrCreate(
                ['slug' => $slug],
                $categoryData,
            );
        }
    }

    /**
     * @return array<string, array{name: string, badge_label: ?string, option_schema: array<int, array<string, mixed>>}>
     */
    private function categories(): array
    {
        return [
            'makanan' => [
                'name' => 'Makanan',
                'badge_label' => 'Siap Saji',
                'option_schema' => [
                    ['key' => 'serving_note', 'label' => 'Catatan Penyajian', 'type' => 'textarea', 'required' => false, 'max' => 160],
                ],
            ],
            'minuman' => [
                'name' => 'Minuman',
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
            'camilan' => [
                'name' => 'Camilan',
                'badge_label' => 'Baru Dipanggang',
                'option_schema' => [
                    ['key' => 'serving_note', 'label' => 'Catatan Penyajian', 'type' => 'textarea', 'required' => false, 'max' => 160],
                ],
            ],
            'biji-kopi' => [
                'name' => 'Biji Kopi',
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
            'merchandise' => [
                'name' => 'Merchandise',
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
}
