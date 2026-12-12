<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_read_only_customers_with_orders_and_order_totals(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create([
            'name' => 'Dewi Buyer',
            'phone' => '08123456789',
        ]);
        Order::factory()->count(2)->create(['user_id' => $customer->id]);
        $adminOrder = Order::factory()->create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Dewi Buyer')
            ->assertSee('08123456789')
            ->assertSee('Jumlah pesanan')
            ->assertSee('Pesanan terakhir')
            ->assertDontSee($adminOrder->order_number);
    }

    public function test_non_admin_cannot_access_customer_recap(): void
    {
        $this->get(route('admin.customers.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.customers.index'))
            ->assertForbidden();
    }
}
