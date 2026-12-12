<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->temporaryImagePaths() as $slug => $imagePath) {
            DB::table('products')
                ->where('catalog_type', 'product')
                ->where('slug', $slug)
                ->whereNull('image_path')
                ->update(['image_path' => $imagePath]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->temporaryImagePaths() as $slug => $imagePath) {
            DB::table('products')
                ->where('catalog_type', 'product')
                ->where('slug', $slug)
                ->where('image_path', $imagePath)
                ->update(['image_path' => null]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function temporaryImagePaths(): array
    {
        return [
            'floral-drift' => 'products/coffee-beans/terra-roast.jpg',
            'night-harvest' => 'products/coffee-beans/blue-current.jpg',
            'soft-ember' => 'products/coffee-beans/alpine-signal.jpg',
            'forest-light' => 'products/coffee-beans/terra-roast.jpg',
            'pacific-glow' => 'products/coffee-beans/blue-current.jpg',
            'signal-one' => 'products/coffee-beans/alpine-signal.jpg',
            'slow-morning' => 'products/coffee-beans/terra-roast.jpg',
            'afterglow' => 'products/coffee-beans/blue-current.jpg',
            'orchard-bloom' => 'products/coffee-beans/alpine-signal.jpg',
            'urban-harvest' => 'products/coffee-beans/terra-roast.jpg',
            'high-altitude' => 'products/coffee-beans/blue-current.jpg',
            'side-a' => 'products/coffee-beans/alpine-signal.jpg',
            'first-light' => 'products/coffee-beans/terra-roast.jpg',
            'volcanic-gold' => 'products/coffee-beans/blue-current.jpg',
            'garden-notes' => 'products/coffee-beans/alpine-signal.jpg',
            'southern-orbit' => 'products/coffee-beans/terra-roast.jpg',
            'tropical-static' => 'products/coffee-beans/blue-current.jpg',
        ];
    }
};
