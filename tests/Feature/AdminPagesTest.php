<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\StockPurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        Setting::forgetCurrent();
        Setting::create([
            'store_name' => 'Awani Test',
            'currency_symbol' => 'DH',
            'order_form_enabled' => true,
        ]);
        Setting::forgetCurrent();
    }

    public function test_admin_index_pages_render(): void
    {
        $this->seedCatalog();

        $pages = [
            'admin.products.index' => 'Produits',
            'admin.categories.index' => 'Catégories',
            'admin.brands.index' => 'Marques',
            'admin.orders.index' => 'Commandes',
            'admin.reviews.index' => 'Avis clients',
            'admin.accounting.index' => 'Comptabilité',
            'admin.settings.index' => 'Réglages',
        ];

        foreach ($pages as $route => $heading) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_reviews_can_be_approved_and_unapproved(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $review = Review::create([
            'product_id' => $product->id,
            'author_name' => 'Salma B.',
            'rating' => 5,
            'comment' => 'Très bonne qualité.',
            'is_approved' => false,
        ]);

        $this->patch(route('admin.reviews.approve', $review))
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'is_approved' => true,
        ]);

        $this->patch(route('admin.reviews.unapprove', $review))
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'is_approved' => false,
        ]);
    }

    public function test_reviews_can_be_deleted(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $review = Review::create([
            'product_id' => $product->id,
            'author_name' => 'Client test',
            'rating' => 4,
            'comment' => 'Bon produit.',
        ]);

        $this->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_settings_can_be_updated(): void
    {
        $this->put(route('admin.settings.update'), [
            'store_name' => 'Awani Modifié',
            'store_email' => 'bonjour@awani.ma',
            'store_phone' => '0600000000',
            'store_country' => 'Maroc',
            'currency' => 'MAD',
            'currency_symbol' => 'MAD',
            'order_form_enabled' => '1',
            'announcement_bar_active' => '0',
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'store_name' => 'Awani Modifié',
            'store_email' => 'bonjour@awani.ma',
            'currency_symbol' => 'MAD',
            'order_form_enabled' => true,
            'announcement_bar_active' => false,
        ]);
    }

    public function test_accounting_page_summarises_orders_and_purchases(): void
    {
        ['product' => $product] = $this->seedCatalog();

        Order::create([
            'order_number' => 'AW-COMPTA-1',
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_price' => 500,
            'quantity' => 1,
            'total' => 500,
            'customer_name' => 'Client compta',
            'customer_phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => '1, rue du Test',
            'status' => 'delivered',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'FAC-2026-001',
            'supplier' => 'Fournisseur Test',
            'invoice_date' => now()->toDateString(),
            'total_amount' => 200,
        ]);

        StockPurchase::create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'purchase_price' => 100,
            'selling_price' => 250,
            'profit' => 300,
            'purchase_date' => now()->toDateString(),
        ]);

        $this->get(route('admin.accounting.index'))
            ->assertOk()
            ->assertSee('Résultat net')
            ->assertSee('Derniers mouvements')
            ->assertSee('Fournisseur Test')
            ->assertSee('500,00 DH')
            ->assertSee('200,00 DH');
    }

    /**
     * @return array{category: Category, brand: Brand, product: Product}
     */
    private function seedCatalog(): array
    {
        $category = Category::create([
            'name' => 'Casseroles',
            'slug' => 'casseroles',
            'is_active' => true,
            'position' => 1,
        ]);

        $brand = Brand::create([
            'name' => 'Awani',
            'slug' => 'awani',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Casserole inox 24 cm',
            'slug' => 'casserole-inox-24-cm',
            'sku' => 'CAS-001',
            'price' => 249,
            'cost_price' => 120,
            'stock_quantity' => 12,
            'low_stock_threshold' => 4,
            'is_active' => true,
        ]);

        return compact('category', 'brand', 'product');
    }
}
