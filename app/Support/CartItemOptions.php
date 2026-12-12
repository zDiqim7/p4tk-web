<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CartItemOptions
{
    /**
     * @param  array<string, mixed>  $customization
     * @return array<string, mixed>
     */
    public function validate(Product $product, array $customization): array
    {
        $schema = $this->schema($product);
        $optionKeys = array_column($schema, 'key');
        $rules = [
            'customization' => [
                'required',
                $optionKeys === [] ? 'array' : 'array:'.implode(',', $optionKeys),
            ],
        ];

        foreach ($schema as $option) {
            $field = 'customization.'.$option['key'];
            $required = ($option['required'] ?? false) ? 'required' : 'sometimes';
            $values = array_column($option['options'] ?? [], 'value');

            if (in_array($option['type'], ['radio', 'select'], true)) {
                $rules[$field] = [$required, 'string', Rule::in($values)];
            } elseif ($option['type'] === 'checkbox') {
                $rules[$field] = [$required, 'array', 'max:'.count($values)];
                $rules[$field.'.*'] = ['string', 'distinct', Rule::in($values)];
            } elseif ($option['type'] === 'textarea') {
                $rules[$field] = [
                    $required,
                    'nullable',
                    'string',
                    'max:'.($option['max'] ?? 160),
                ];
            }
        }

        $messages = [
            'customization.required' => 'Pilih opsi untuk item ini.',
            'customization.array' => 'Opsi yang dipilih tidak sesuai dengan kategori item.',
        ];

        foreach ($schema as $option) {
            $field = 'customization.'.$option['key'];
            $label = strtolower($option['label']);
            $messages[$field.'.required'] = 'Pilih '.$label.'.';
            $messages[$field.'.in'] = 'Pilihan '.$label.' tidak tersedia.';
            $messages[$field.'.array'] = 'Format '.$label.' tidak valid.';
            $messages[$field.'.*.distinct'] = 'Pilihan '.$label.' tidak boleh berulang.';
            $messages[$field.'.*.in'] = 'Pilihan '.$label.' tidak tersedia.';
        }

        $validated = Validator::make(
            ['customization' => $customization],
            $rules,
            $messages,
        )->validate()['customization'];

        foreach ($schema as $option) {
            if (($option['type'] ?? null) === 'checkbox' && isset($validated[$option['key']])) {
                sort($validated[$option['key']]);
            }
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $customization
     */
    public function price(Product $product, array $customization): float
    {
        $price = (float) $product->price;

        foreach ($this->schema($product) as $option) {
            $value = $customization[$option['key']] ?? null;
            $selectedValues = is_array($value) ? $value : [$value];

            foreach ($option['options'] ?? [] as $choice) {
                if (in_array($choice['value'], $selectedValues, true)) {
                    $price += (float) ($choice['price'] ?? 0);
                }
            }
        }

        return round($price, 2);
    }

    /**
     * @param  array<string, mixed>  $customization
     */
    public function summary(Product $product, array $customization): string
    {
        $summary = [];

        foreach ($this->schema($product) as $option) {
            if (! array_key_exists($option['key'], $customization)) {
                continue;
            }

            $value = $customization[$option['key']];

            if ($option['type'] === 'textarea') {
                if (trim((string) $value) !== '') {
                    $summary[] = $option['label'].': '.trim((string) $value);
                }

                continue;
            }

            $selectedValues = is_array($value) ? $value : [$value];
            $labels = collect($option['options'] ?? [])
                ->filter(fn (array $choice): bool => in_array($choice['value'], $selectedValues, true))
                ->pluck('label')
                ->all();

            if ($labels !== []) {
                $summary[] = $option['label'].': '.implode(', ', $labels);
            }
        }

        return implode(' / ', $summary);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function schema(Product $product): array
    {
        $product->loadMissing('category');

        return $product->category?->option_schema ?? [];
    }
}
