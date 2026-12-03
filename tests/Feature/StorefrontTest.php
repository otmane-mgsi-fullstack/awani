<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\DemoProductsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Le cache statique des réglages ne doit pas fuiter entre les tests.
        Setting::forgetCurrent();
    }

    private function createSettings(array $attributes = []): Setting
    {
        $settings = Setting::create(array_merge([
            'store_name' => 'Awani Test',
            'currency_symbol' => 'DH',
            'order_form_enabled' => true,
            'whatsapp_number' => '212600000000',
            'banner_title' => 'Bienvenue',
        ], $attributes));

        Setting::forgetCurrent();

        return $settings;
    }

    private function createProduct(array $attributes = []): Product
    {
        $category = Category::create([
            'name' => 'Casseroles',
            'slug' => 'casseroles-test',
            'position' => 1,
            'is_active' => true,
        ]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Casserole test 24 cm',
            'slug' => 'casserole-test-24-cm',
            'sku' => 'TEST-001',
            'price' => 250,
            'compare_price' => 300,
            'stock_quantity' => 10,
            'low_stock_threshold' => 5,
            'is_active' => true,
            'is_featured' => true,
        ], $attributes));
    }

    public function test_home_page_works_with_empty_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Les catégories arrivent très bientôt.')
            ->assertSee('Aucun produit pour le moment.');
    }

    public function test_home_page_renders_demo_catalog(): void
    {
        $this->createSettings();
        $this->seed(DemoProductsSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Casserole inox 24 cm')
            ->assertSee('data-product-slug="casserole-inox-24-cm"', false)
            ->assertSee('id="promotions"', false)
            ->assertSee('id="orderModal"', false)
            ->assertSee('id="contact"', false);
    }

    public function test_products_index_is_reachable(): void
    {
        $this->createSettings();
        $product = $this->createProduct();

        $this->get(route('products.index'))->assertOk()->assertSee($product->name);
    }

    public function test_products_show_is_reachable(): void
    {
        $this->createSettings();
        $product = $this->createProduct();

        $this->get(route('products.show', $product))->assertOk()->assertSee($product->name);
    }

    public function test_order_form_creates_an_order_and_decrements_stock(): void
    {
        $this->createSettings();
        $product = $this->createProduct();

        $response = $this->post(route('order.store', $product), [
            'name' => 'Salma B.',
            'phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => '45, boulevard Zerktouni',
            'quantity' => 2,
            'notes' => 'Appeler avant la livraison.',
        ]);

        $order = Order::first();

        $this->assertNotNull($order);
        $response->assertRedirect(route('order.thanks', $order->order_number));

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Salma B.',
            'quantity' => 2,
            'total' => 500,
        ]);

        $this->assertSame(8, $product->fresh()->stock_quantity);

        $this->get(route('order.thanks', $order->order_number))
            ->assertOk()
            ->assertSee('Merci Salma B.');
    }

    public function test_quantity_cannot_exceed_stock(): void
    {
        $this->createSettings();
        $product = $this->createProduct(['stock_quantity' => 3]);

        $this->from(route('products.show', $product))
            ->post(route('order.store', $product), [
                'name' => 'Client',
                'phone' => '0600000000',
                'city' => 'Rabat',
                'address' => 'Rue test',
                'quantity' => 5,
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, Order::count());
    }

    public function test_whatsapp_only_mode_never_shows_the_order_form(): void
    {
        $this->createSettings(['order_form_enabled' => false]);
        $this->createProduct();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="orderModal"', false)
            ->assertSee('Commander sur WhatsApp');
    }

    public function test_inactive_product_returns_404(): void
    {
        $this->createSettings();
        $product = $this->createProduct(['is_active' => false]);

        $this->get(route('products.show', $product))->assertNotFound();
    }
}
