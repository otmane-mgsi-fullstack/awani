<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        Setting::forgetCurrent();
    }

    public function test_dashboard_renders_with_khamba_layout(): void
    {
        Setting::create([
            'store_name' => 'Awani Test',
            'currency_symbol' => 'DH',
        ]);
        Setting::forgetCurrent();

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertSee('id="salesChart"', false)
            ->assertSee('id="growthChart"', false)
            ->assertSee('id="reportModal"', false)
            ->assertSee('class="footer-x"', false)
            ->assertSee('Awani Test');
    }

    public function test_pending_orders_are_counted_in_the_sidebar(): void
    {
        $this->createOrder(['status' => 'pending']);
        $this->createOrder(['status' => 'delivered']);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<em class="sb-badge">1</em>', false);
    }

    public function test_dashboard_reflects_real_sales(): void
    {
        $this->createOrder([
            'order_number' => 'AW-4242',
            'status' => 'delivered',
            'unit_price' => 500,
            'total' => 500,
        ]);
        $this->createOrder([
            'order_number' => 'AW-4243',
            'status' => 'cancelled',
            'unit_price' => 999,
            'total' => 999,
        ]);

        $this->get(route('admin.dashboard', ['periode' => '30j']))
            ->assertOk()
            ->assertSee('AW-4242')
            ->assertSee('AW-4243')
            ->assertSee('500 DH')
            ->assertDontSee('245 450 DH');
    }

    private function createOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'AW-'.uniqid(),
            'product_name' => 'Casserole test',
            'product_sku' => 'TEST-001',
            'unit_price' => 250,
            'quantity' => 1,
            'total' => 250,
            'customer_name' => 'Client test',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => '45, boulevard Zerktouni',
            'status' => 'pending',
        ], $attributes));
    }
}
