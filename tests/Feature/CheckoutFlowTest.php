<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_checkout_saves_customization_and_order_for_admin_queue(): void
    {
        $this->seed(CategorySeeder::class);
        $category = Category::query()->where('slug', 'biji-kopi')->firstOrFail();
        $product = Product::factory()->for($category)->create([
            'name' => 'Arabika Sumatra',
            'catalog_type' => 'product',
            'price' => '85000.00',
            'image_path' => 'assets/img/menu/decaf.jpg',
        ]);
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'order_type' => 'expedited_shipping',
            'customization' => [
                'grind_size' => 'coarse',
                'pack_size' => '1kg',
            ],
        ])->assertRedirect(route('cart.index'));

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Pengiriman ekspedisi reguler')
            ->assertSee('170.000');
        $idempotencyKey = session('checkout.idempotency_key');

        $this->post(route('checkout.store'), [
            'idempotency_key' => $idempotencyKey,
            'order_type' => 'expedited_shipping',
            'name' => 'Dewi Buyer',
            'email' => 'dewi@example.test',
            'phone' => '08123456789',
            'delivery_address' => 'Jl. Kopi No. 1',
        ])->assertRedirect(route('cart.index'));

        $this->post(route('checkout.store'), [
            'idempotency_key' => $idempotencyKey,
            'order_type' => 'expedited_shipping',
            'name' => 'Dewi Buyer',
            'email' => 'dewi@example.test',
            'phone' => '08123456789',
            'delivery_address' => 'Jl. Kopi No. 1',
        ])->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('cart-order-alert', false)
            ->assertSee('berhasil dibuat');

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame('expedited_shipping', $order->order_type);
        $this->assertSame('170000.00', $order->total);
        $this->assertSame('dewi@example.test', json_decode($order->notes, true)['email']);
        $this->assertSame([
            'grind_size' => 'coarse',
            'pack_size' => '1kg',
        ], $order->items->first()->customization);
        $this->assertSame([], session('cart', []));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Arabika Sumatra')
            ->assertSee('Dewi Buyer')
            ->assertSee('pending');
    }

    public function test_checkout_requires_delivery_address_for_delivery_order(): void
    {
        $this->seed(CategorySeeder::class);
        $category = Category::query()->where('slug', 'minuman')->firstOrFail();
        $product = Product::factory()->for($category)->create([
            'catalog_type' => 'menu',
            'price' => '25000.00',
        ]);
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'order_type' => 'instant_delivery',
            'customization' => ['temperature' => 'hot', 'sugar_level' => 'regular'],
        ])->assertRedirect(route('cart.index'));

        $this->from(route('checkout.index'))
            ->post(route('checkout.store'), [
                'order_type' => 'instant_delivery',
                'name' => 'Rani',
                'phone' => '08123456789',
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors(['delivery_address']);

        $this->assertSame(0, Order::query()->count());
        $this->assertCount(1, session('cart'));
    }

    public function test_checkout_uses_current_database_prices_instead_of_stale_session_prices(): void
    {
        $this->seed(CategorySeeder::class);
        $category = Category::query()->where('slug', 'biji-kopi')->firstOrFail();
        $product = Product::factory()->for($category)->create([
            'catalog_type' => 'product',
            'price' => '85000.00',
        ]);
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'order_type' => 'expedited_shipping',
            'customization' => [
                'grind_size' => 'coarse',
                'pack_size' => '1kg',
            ],
        ])->assertRedirect(route('cart.index'));

        $product->update(['price' => '91000.00']);
        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('91.000');

        $this->post(route('checkout.store'), [
            'idempotency_key' => session('checkout.idempotency_key'),
            'order_type' => 'expedited_shipping',
            'name' => 'Dewi Buyer',
            'phone' => '08123456789',
            'delivery_address' => 'Jl. Kopi No. 1',
        ])->assertRedirect(route('cart.index'));

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('91000.00', $order->total);
        $this->assertSame('91000.00', $order->items->first()->price);
    }

    public function test_checkout_post_is_limited_to_six_requests_per_minute(): void
    {
        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'order_type' => 'instant_pickup',
            'name' => 'Dewi Buyer',
            'phone' => '08123456789',
        ];

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('checkout.store'), $payload)
                ->assertRedirect(route('cart.index'));
        }

        $this->post(route('checkout.store'), $payload)->assertTooManyRequests();
    }
}
