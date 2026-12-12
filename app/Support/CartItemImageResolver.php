<?php

namespace App\Support;

use App\Models\Product;

class CartItemImageResolver
{
    /**
     * @param  array<string, array<string, mixed>>  $items
     * @return array<string, array<string, mixed>>
     */
    public function resolve(array $items): array
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values();

        $products = $productIds->isEmpty()
            ? collect()
            : Product::query()->whereKey($productIds)->get(['id', 'image_path'])->keyBy('id');

        foreach ($items as $key => $item) {
            $product = $products->get($item['product_id'] ?? null);
            $fallback = Product::make(['image_path' => $item['image_path'] ?? null]);
            $item['image_url'] = $product?->image_url ?? $fallback->image_url;
            $items[$key] = $item;
        }

        return $items;
    }
}
