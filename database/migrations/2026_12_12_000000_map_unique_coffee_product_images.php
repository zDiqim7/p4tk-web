<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach ($this->imagePaths() as $slug => $paths) {
                DB::table('products')
                    ->where('catalog_type', 'product')
                    ->whereIn('category_id', DB::table('categories')->select('id')->where('slug', 'biji-kopi'))
                    ->where('slug', $slug)
                    ->where('image_path', $paths['from'])
                    ->update(['image_path' => $paths['to']]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            foreach ($this->imagePaths() as $slug => $paths) {
                DB::table('products')
                    ->where('catalog_type', 'product')
                    ->whereIn('category_id', DB::table('categories')->select('id')->where('slug', 'biji-kopi'))
                    ->where('slug', $slug)
                    ->where('image_path', $paths['to'])
                    ->update(['image_path' => $paths['from']]);
            }
        });
    }

    /**
     * @return array<string, array{from: string, to: string}>
     */
    private function imagePaths(): array
    {
        return [
            'floral-drift' => ['from' => 'products/coffee-beans/terra-roast.jpg', 'to' => 'products/coffee-beans/solar-bloom.jpg'],
            'night-harvest' => ['from' => 'products/coffee-beans/blue-current.jpg', 'to' => 'products/coffee-beans/midnight-grove.jpg'],
            'soft-ember' => ['from' => 'products/coffee-beans/alpine-signal.jpg', 'to' => 'products/coffee-beans/valvet-dawn.jpg'],
            'forest-light' => ['from' => 'products/coffee-beans/terra-roast.jpg', 'to' => 'products/coffee-beans/moss-morning.jpg'],
            'pacific-glow' => ['from' => 'products/coffee-beans/blue-current.jpg', 'to' => 'products/coffee-beans/ember-coast.jpg'],
            'signal-one' => ['from' => 'products/coffee-beans/alpine-signal.jpg', 'to' => 'products/coffee-beans/static-theory.jpg'],
            'slow-morning' => ['from' => 'products/coffee-beans/terra-roast.jpg', 'to' => 'products/coffee-beans/sunday-ritual.jpg'],
            'afterglow' => ['from' => 'products/coffee-beans/blue-current.jpg', 'to' => 'products/coffee-beans/violet-hour.jpg'],
            'orchard-bloom' => ['from' => 'products/coffee-beans/alpine-signal.jpg', 'to' => 'products/coffee-beans/wild-orchard.jpg'],
            'urban-harvest' => ['from' => 'products/coffee-beans/terra-roast.jpg', 'to' => 'products/coffee-beans/concrete-bloom.jpg'],
            'high-altitude' => ['from' => 'products/coffee-beans/blue-current.jpg', 'to' => 'products/coffee-beans/citrus-theory.jpg'],
            'side-a' => ['from' => 'products/coffee-beans/alpine-signal.jpg', 'to' => 'products/coffee-beans/analog-days.jpg'],
            'first-light' => ['from' => 'products/coffee-beans/terra-roast.jpg', 'to' => 'products/coffee-beans/daybreak-club.jpg'],
            'volcanic-gold' => ['from' => 'products/coffee-beans/blue-current.jpg', 'to' => 'products/coffee-beans/obsidian-works.jpg'],
            'garden-notes' => ['from' => 'products/coffee-beans/alpine-signal.jpg', 'to' => 'products/coffee-beans/paper-garden.jpg'],
            'southern-orbit' => ['from' => 'products/coffee-beans/terra-roast.jpg', 'to' => 'products/coffee-beans/red-meridian.jpg'],
            'tropical-static' => ['from' => 'products/coffee-beans/blue-current.jpg', 'to' => 'products/coffee-beans/golden-frequency.jpg'],
        ];
    }
};
