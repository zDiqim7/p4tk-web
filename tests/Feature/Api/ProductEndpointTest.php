<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_endpoint_returns_available_products_with_category_data(): void
    {
        $category = Category::factory()->create(['name' => 'Kopi']);
        Product::factory()->for($category)->create([
            'name' => 'Latte',
            'slug' => 'latte',
            'catalog_type' => 'product',
            'price' => '25000.00',
            'is_available' => true,
        ]);
        Product::factory()->for($category)->create([
            'name' => 'Kopi Habis',
            'slug' => 'kopi-habis',
            'catalog_type' => 'product',
            'is_available' => false,
        ]);

        $this->getJson(route('v1.products.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Latte')
            ->assertJsonPath('data.0.category.name', 'Kopi')
            ->assertJsonPath('data.0.price', '25000.00');
    }

    public function test_products_endpoint_filters_by_category_and_sorts_by_price(): void
    {
        $coffeeCategory = Category::factory()->create(['slug' => 'kopi']);
        Product::factory()->for($coffeeCategory)->create(['slug' => 'latte', 'catalog_type' => 'product', 'price' => 25000]);
        Product::factory()->for($coffeeCategory)->create(['slug' => 'flat-white', 'catalog_type' => 'product', 'price' => 18000]);
        Product::factory()->create(['slug' => 'tea', 'catalog_type' => 'product']);

        $this->getJson(route('v1.products.index', ['category' => 'kopi', 'sort' => 'price_low_high']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'flat-white')
            ->assertJsonPath('data.1.slug', 'latte');
    }

    public function test_product_image_url_is_built_from_storage_base_url(): void
    {
        config()->set('filesystems.disks.s3.url', 'https://cdn.example.test/storage/');

        $product = Product::factory()->create([
            'catalog_type' => 'product',
            'image_path' => '/products/coffee-beans/alpine-signal.jpg',
        ]);

        $this->assertSame(
            'https://cdn.example.test/storage/products/coffee-beans/alpine-signal.jpg',
            $product->image_url,
        );

        $this->getJson(route('v1.products.index'))
            ->assertOk()
            ->assertJsonPath('data.0.image_url', 'https://cdn.example.test/storage/products/coffee-beans/alpine-signal.jpg');
    }

    public function test_product_image_url_uses_local_placeholder_when_path_is_empty(): void
    {
        $product = Product::make(['image_path' => null]);

        $this->assertSame(asset('assets/img/logo/coffee-cup.png'), $product->image_url);
    }

    public function test_product_image_url_keeps_local_assets_out_of_storage_url(): void
    {
        config()->set('filesystems.disks.s3.url', 'https://cdn.example.test/storage/');

        $product = Product::make(['image_path' => 'assets/img/products/terra-roast.jpg']);

        $this->assertSame(asset('assets/img/products/terra-roast.jpg'), $product->image_url);
    }

    public function test_product_seeder_assigns_image_urls_for_all_catalog_items(): void
    {
        config()->set('filesystems.disks.s3.url', 'https://cdn.example.test/storage/');

        $this->seed(ProductSeeder::class);

        $products = Product::query()->get();

        $this->assertCount(36, $products);
        $this->assertSame(0, Product::query()->whereNull('image_path')->count());
        $this->assertSame(
            20,
            Product::query()->where('catalog_type', 'product')->distinct()->count('image_path'),
        );
        $this->assertDatabaseHas('products', [
            'slug' => 'soft-ember',
            'image_path' => 'products/coffee-beans/valvet-dawn.jpg',
        ]);

        foreach ($products as $product) {
            $this->assertStringStartsWith('https://cdn.example.test/storage/', $product->image_url);
        }
    }

    public function test_product_seeder_replaces_legacy_paths_but_preserves_custom_paths(): void
    {
        $this->seed(ProductSeeder::class);

        Product::query()->where('slug', 'floral-drift')->update([
            'image_path' => 'products/coffee-beans/custom-roast.jpg',
        ]);
        Product::query()->where('slug', 'night-harvest')->update([
            'image_path' => 'products/coffee-beans/blue-current.jpg',
        ]);

        $this->seed(ProductSeeder::class);

        $this->assertSame(
            'products/coffee-beans/custom-roast.jpg',
            Product::query()->where('slug', 'floral-drift')->value('image_path'),
        );
        $this->assertSame(
            'products/coffee-beans/midnight-grove.jpg',
            Product::query()->where('slug', 'night-harvest')->value('image_path'),
        );
    }

    public function test_product_image_migration_backfills_null_paths_and_rolls_back_only_its_mappings(): void
    {
        $category = Category::factory()->create();
        $temporaryImagePaths = [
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

        foreach (array_keys($temporaryImagePaths) as $slug) {
            Product::factory()->for($category)->create([
                'slug' => $slug,
                'catalog_type' => 'product',
                'image_path' => null,
            ]);
        }

        $existingProduct = Product::factory()->for($category)->create([
            'slug' => 'existing-product-image',
            'catalog_type' => 'product',
            'image_path' => 'products/coffee-beans/terra-roast.jpg',
        ]);
        $migration = require database_path('migrations/2026_12_11_170516_backfill_missing_coffee_product_images.php');

        $migration->up();

        foreach ($temporaryImagePaths as $slug => $imagePath) {
            $this->assertSame($imagePath, Product::query()->where('slug', $slug)->value('image_path'));
        }

        $migration->down();

        $this->assertSame(
            0,
            Product::query()
                ->whereIn('slug', array_keys($temporaryImagePaths))
                ->whereNotNull('image_path')
                ->count(),
        );
        $this->assertSame('products/coffee-beans/terra-roast.jpg', $existingProduct->fresh()->image_path);
    }

    public function test_unique_coffee_image_migration_is_idempotent_and_preserves_unmapped_paths(): void
    {
        $category = Category::factory()->create(['slug' => 'biji-kopi']);
        $imagePaths = [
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

        foreach ($imagePaths as $slug => $paths) {
            Product::factory()->for($category)->create([
                'slug' => $slug,
                'catalog_type' => 'product',
                'image_path' => $paths['from'],
            ]);
        }

        $customProduct = Product::factory()->for($category)->create([
            'slug' => 'custom-coffee-image',
            'catalog_type' => 'product',
            'image_path' => 'products/coffee-beans/custom-roast.jpg',
        ]);
        $migration = require database_path('migrations/2026_12_12_000000_map_unique_coffee_product_images.php');

        $migration->up();
        $migration->up();

        foreach ($imagePaths as $slug => $paths) {
            $this->assertSame(
                $paths['to'],
                Product::query()->where('slug', $slug)->value('image_path'),
            );
        }
        $this->assertSame(
            17,
            Product::query()
                ->whereIn('slug', array_keys($imagePaths))
                ->distinct()
                ->count('image_path'),
        );
        $this->assertSame('products/coffee-beans/custom-roast.jpg', $customProduct->fresh()->image_path);

        $migration->down();

        foreach ($imagePaths as $slug => $paths) {
            $this->assertSame(
                $paths['from'],
                Product::query()->where('slug', $slug)->value('image_path'),
            );
        }
        $this->assertSame('products/coffee-beans/custom-roast.jpg', $customProduct->fresh()->image_path);
    }

    public function test_products_endpoint_filters_by_catalog_type_query_parameter(): void
    {
        Product::factory()->create([
            'slug' => 'ready-coffee',
            'catalog_type' => 'menu',
            'is_available' => true,
        ]);
        Product::factory()->create([
            'slug' => 'coffee-beans',
            'catalog_type' => 'product',
            'is_available' => true,
        ]);

        $this->assertDatabaseHas('products', ['slug' => 'ready-coffee', 'catalog_type' => 'menu']);
        $this->getJson(route('v1.products.index', ['type' => 'menu']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'ready-coffee');
    }

    public function test_menu_endpoint_filters_by_category_and_uses_twelve_item_pages(): void
    {
        $category = Category::factory()->create(['slug' => 'minuman']);

        Product::factory()
            ->count(13)
            ->for($category)
            ->sequence([
                'catalog_type' => 'menu',
                'is_available' => true,
            ])
            ->create();

        $this->getJson(route('v1.menu.index', ['category' => 'minuman', 'per_page' => 12]))
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 13);

        $this->getJson(route('v1.menu.index', [
            'category' => 'minuman',
            'per_page' => 12,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_product_filter_options_include_available_distinct_catalog_facets(): void
    {
        $productCategory = Category::factory()->create(['slug' => 'biji-kopi']);
        $productAttributes = [
            'type' => 'Biji kopi',
            'roast_level' => 'Medium',
            'taste_type' => 'Balanced',
            'coffee_tastes_like' => 'Cokelat',
            'region' => 'Sumatra',
            'origin' => 'Indonesia',
            'process' => 'Washed',
        ];

        Product::factory()->for($productCategory)->create([
            'catalog_type' => 'product',
            'catalog_attributes' => $productAttributes,
        ]);
        Product::factory()->for($productCategory)->create([
            'catalog_type' => 'product',
            'catalog_attributes' => $productAttributes,
        ]);
        Product::factory()->for($productCategory)->create([
            'catalog_type' => 'product',
            'is_available' => false,
            'catalog_attributes' => ['origin' => 'Unavailable origin'],
        ]);

        $menuCategory = Category::factory()->create(['slug' => 'minuman']);
        Product::factory()->for($menuCategory)->create([
            'catalog_type' => 'menu',
            'catalog_attributes' => ['origin' => 'Menu origin'],
        ]);

        $this->getJson(route('v1.products.filters'))
            ->assertOk()
            ->assertJsonPath('data.categories.0.slug', 'biji-kopi')
            ->assertJsonPath('data.facets.type', ['Biji kopi'])
            ->assertJsonPath('data.facets.origin', ['Indonesia'])
            ->assertJsonPath('data.facets.process', ['Washed']);
    }

    public function test_product_endpoint_filters_by_catalog_facet_values(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create([
            'slug' => 'sumatra-coffee',
            'catalog_type' => 'product',
            'catalog_attributes' => ['origin' => 'Indonesia', 'roast_level' => 'Medium'],
        ]);
        Product::factory()->for($category)->create([
            'slug' => 'colombia-coffee',
            'catalog_type' => 'product',
            'catalog_attributes' => ['origin' => 'Colombia', 'roast_level' => 'Light'],
        ]);

        $this->getJson(route('v1.products.index', [
            'origin' => 'Indonesia',
            'roast_level' => 'Medium',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'sumatra-coffee');
    }

    public function test_public_categories_are_limited_to_the_requested_catalog_type(): void
    {
        $menuCategory = Category::factory()->create(['slug' => 'makanan']);
        Product::factory()->for($menuCategory)->create(['catalog_type' => 'menu', 'is_available' => true]);

        $productCategory = Category::factory()->create(['slug' => 'biji-kopi']);
        Product::factory()->for($productCategory)->create(['catalog_type' => 'product', 'is_available' => true]);

        $this->getJson(route('v1.menu.categories.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'makanan');

        $this->getJson(route('v1.products.categories.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'biji-kopi');
    }

    public function test_per_page_is_capped_at_twelve(): void
    {
        $this->getJson(route('v1.menu.index', ['per_page' => 13]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }
}
