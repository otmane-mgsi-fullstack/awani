<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\StockPurchase;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockManagementTest extends TestCase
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

    public function test_stock_and_purchase_pages_render(): void
    {
        ['product' => $product, 'category' => $category] = $this->seedCatalog();

        $purchase = StockPurchase::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'purchase_price' => 100,
            'selling_price' => 249,
            'profit' => 298,
            'purchase_date' => now()->toDateString(),
        ]);

        $movement = StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'direction' => 'in',
            'reason' => 'adjustment',
            'quantity' => 1,
            'balance_after' => $product->stock_quantity,
            'occurred_at' => now(),
        ]);

        $pages = [
            route('admin.stock.index') => 'Mouvements de stock',
            route('admin.stock.create') => 'Nouveau mouvement de stock',
            route('admin.stock.product', $product) => 'Historique du produit',
            route('admin.stock.edit', $movement) => 'Modifier le mouvement',
            route('admin.purchases.index') => 'Achats fournisseurs',
            route('admin.purchases.create') => 'Nouvel achat fournisseur',
            route('admin.purchases.edit', $purchase) => 'Modifier l’achat fournisseur',
            route('admin.products.create') => 'Nouveau produit',
            route('admin.products.edit', $product) => 'Modifier le produit',
        ];

        foreach ($pages as $url => $heading) {
            $this->get($url)->assertOk()->assertSee($heading);
        }
    }

    public function test_purchase_creates_an_entry_movement_and_increases_stock(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $this->post(route('admin.purchases.store'), [
            'product_id' => $product->id,
            'quantity' => 4,
            'purchase_price' => 100,
            'selling_price' => 249,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'FAC-STOCK-1',
            'supplier' => 'Fournisseur Test',
            'notes' => 'Réapprovisionnement',
        ])->assertRedirect(route('admin.purchases.index'));

        $this->assertSame(16, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_purchases', [
            'product_id' => $product->id,
            'quantity' => 4,
            'profit' => 596,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'direction' => 'in',
            'reason' => 'purchase',
            'quantity' => 4,
            'balance_after' => 16,
            'reference' => 'FAC-STOCK-1',
        ]);

        $invoice = Invoice::query()->where('invoice_number', 'FAC-STOCK-1')->firstOrFail();
        $this->assertEquals(400, $invoice->total_amount);
    }

    public function test_purchase_update_adjusts_stock_with_a_delta(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $purchase = StockPurchase::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 3,
            'purchase_price' => 100,
            'selling_price' => 249,
            'profit' => 447,
            'purchase_date' => now()->toDateString(),
        ]);

        $this->put(route('admin.purchases.update', $purchase), [
            'product_id' => $product->id,
            'quantity' => 7,
            'purchase_price' => 110,
            'selling_price' => 249,
            'purchase_date' => now()->toDateString(),
        ])->assertRedirect(route('admin.purchases.index'));

        $this->assertSame(16, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'reason' => 'purchase_adjustment',
            'direction' => 'in',
            'quantity' => 4,
        ]);
    }

    public function test_purchase_deletion_reverses_the_stock_entry(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $purchase = StockPurchase::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 5,
            'purchase_price' => 90,
            'selling_price' => 249,
            'profit' => 795,
            'purchase_date' => now()->toDateString(),
        ]);

        app(StockService::class)->record(
            $product,
            'in',
            'purchase',
            5,
            ['reference_model' => $purchase, 'reference' => 'Achat direct']
        );

        $this->delete(route('admin.purchases.destroy', $purchase))
            ->assertRedirect(route('admin.purchases.index'));

        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertDatabaseMissing('stock_purchases', ['id' => $purchase->id]);
        $this->assertDatabaseHas('stock_movements', [
            'reason' => 'purchase_reversal',
            'direction' => 'out',
            'quantity' => 5,
        ]);
    }

    public function test_manual_adjustments_create_entry_and_exit_movements(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $this->post(route('admin.stock.store'), [
            'product_id' => $product->id,
            'direction' => 'in',
            'reason' => 'adjustment',
            'quantity' => 3,
            'note' => 'Inventaire',
        ])->assertRedirect(route('admin.stock.index'));

        $this->assertSame(15, $product->fresh()->stock_quantity);

        $this->post(route('admin.stock.store'), [
            'product_id' => $product->id,
            'direction' => 'out',
            'reason' => 'damage',
            'quantity' => 2,
            'note' => 'Casse',
        ])->assertRedirect(route('admin.stock.index'));

        $this->assertSame(13, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['reason' => 'adjustment', 'quantity' => 3]);
        $this->assertDatabaseHas('stock_movements', ['reason' => 'damage', 'direction' => 'out', 'quantity' => 2]);
    }

    public function test_manual_exit_cannot_exceed_available_stock(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $this->post(route('admin.stock.store'), [
            'product_id' => $product->id,
            'direction' => 'out',
            'reason' => 'loss',
            'quantity' => 99,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::query()->where('direction', 'out')->count());
    }

    public function test_manual_adjustment_can_be_updated_and_deleted(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $movement = StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'direction' => 'out',
            'reason' => 'loss',
            'quantity' => 2,
            'balance_after' => 10,
            'occurred_at' => now(),
        ]);

        app(StockService::class)->record(
            $product,
            'out',
            'loss',
            2,
            ['reference_model' => $movement, 'reference' => 'Ajustement manuel']
        );

        $this->put(route('admin.stock.update', $movement), [
            'product_id' => $product->id,
            'direction' => 'out',
            'reason' => 'damage',
            'quantity' => 5,
        ])->assertRedirect(route('admin.stock.index'));

        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'id' => $movement->id,
            'reason' => 'damage',
            'quantity' => 5,
        ]);

        $this->delete(route('admin.stock.destroy', $movement))
            ->assertRedirect(route('admin.stock.index'));

        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertDatabaseMissing('stock_movements', ['id' => $movement->id]);
    }

    public function test_order_creation_records_a_sale_movement(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $this->post(route('order.store', $product), $this->orderPayload(2))
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'direction' => 'out',
            'reason' => 'sale',
            'quantity' => 2,
            'balance_after' => 10,
            'reference' => $order->order_number,
        ]);
    }

    public function test_cancelling_an_order_restores_stock(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $this->post(route('order.store', $product), $this->orderPayload(3));
        $order = Order::query()->firstOrFail();

        $this->patch(route('admin.orders.status', $order), [
            'status' => 'cancelled',
            'admin_notes' => 'Client absent',
        ])->assertRedirect();

        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'direction' => 'in',
            'reason' => 'sale_cancel',
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'admin_notes' => 'Client absent',
        ]);
    }

    public function test_returning_an_order_restores_stock_and_reopening_deducts_it_again(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $this->post(route('order.store', $product), $this->orderPayload(4));
        $order = Order::query()->firstOrFail();

        $this->patch(route('admin.orders.status', $order), ['status' => 'returned'])->assertRedirect();
        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['reason' => 'sale_return', 'quantity' => 4]);

        $this->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])->assertRedirect();
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['reason' => 'sale_reopen', 'direction' => 'out', 'quantity' => 4]);
    }

    public function test_product_can_be_created_with_an_initial_stock_movement(): void
    {
        ['category' => $category] = $this->seedCatalog();

        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Nouvelle casserole',
            'sku' => 'NEW-001',
            'price' => 199,
            'initial_stock' => 6,
            'low_stock_threshold' => 5,
            'cost_price' => 100,
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('sku', 'NEW-001')->firstOrFail();

        $this->assertSame(6, $product->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'reason' => 'initial',
            'quantity' => 6,
            'balance_after' => 6,
        ]);
    }

    public function test_order_status_validation_rejects_unknown_status(): void
    {
        ['product' => $product] = $this->seedCatalog();

        $this->post(route('order.store', $product), $this->orderPayload(1));
        $order = Order::query()->firstOrFail();

        $this->patch(route('admin.orders.status', $order), ['status' => 'unknown'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
    }

    /**
     * @return array{name: string, phone: string, city: string, address: string, quantity: int}
     */
    private function orderPayload(int $quantity): array
    {
        return [
            'name' => 'Client test',
            'phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => '1, rue du Test',
            'quantity' => $quantity,
        ];
    }

    /**
     * @return array{category: Category, product: Product}
     */
    private function seedCatalog(): array
    {
        $category = Category::create([
            'name' => 'Casseroles',
            'slug' => 'casseroles',
            'is_active' => true,
            'position' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Casserole inox 24 cm',
            'slug' => 'casserole-inox-24-cm',
            'sku' => 'CAS-001',
            'price' => 249,
            'cost_price' => 120,
            'stock_quantity' => 12,
            'low_stock_threshold' => 4,
            'is_active' => true,
        ]);

        return compact('category', 'product');
    }
}
