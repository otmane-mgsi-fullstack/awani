<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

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

    public function test_category_crud_manages_its_image(): void
    {
        Storage::fake('public');

        $this->post(route('admin.categories.store'), [
            'name' => 'Ustensiles',
            'slug' => 'ustensiles',
            'position' => 2,
            'is_active' => '1',
            'image' => $this->image('category.png'),
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'ustensiles')->firstOrFail();
        $oldImage = $category->image;

        $this->assertNotNull($oldImage);
        Storage::disk('public')->assertExists($oldImage);
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Ustensiles');
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Modifier la catégorie');

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Ustensiles de cuisine',
            'slug' => 'ustensiles-de-cuisine',
            'position' => 3,
            'is_active' => '1',
            'image' => $this->image('category-new.png'),
        ])->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('Ustensiles de cuisine', $category->name);
        $this->assertNotSame($oldImage, $category->image);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($category->image);

        $newImage = $category->image;

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        Storage::disk('public')->assertMissing($newImage);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::create([
            'name' => 'Casseroles',
            'slug' => 'casseroles',
            'is_active' => true,
        ]);

        Product::create($this->productAttributes($category));

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_brand_crud_manages_its_logo(): void
    {
        Storage::fake('public');

        $this->post(route('admin.brands.store'), [
            'name' => 'Awani',
            'slug' => 'awani',
            'description' => 'Marque maison',
            'is_active' => '1',
            'logo' => $this->image('brand.png'),
        ])->assertRedirect(route('admin.brands.index'));

        $brand = Brand::query()->where('slug', 'awani')->firstOrFail();
        $logo = $brand->logo;

        $this->assertNotNull($logo);
        Storage::disk('public')->assertExists($logo);
        $this->get(route('admin.brands.index'))->assertOk()->assertSee('Awani');
        $this->get(route('admin.brands.edit', $brand))->assertOk()->assertSee('Modifier la marque');

        $this->put(route('admin.brands.update', $brand), [
            'name' => 'Awani Maison',
            'slug' => 'awani-maison',
            'description' => 'Marque maison',
            'is_active' => '1',
        ])->assertRedirect(route('admin.brands.index'));

        $brand->refresh();
        $this->assertSame('Awani Maison', $brand->name);
        $this->assertSame($logo, $brand->logo);

        $this->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
        Storage::disk('public')->assertMissing($logo);
    }

    public function test_product_images_are_stored_and_displayed_in_admin_and_storefront(): void
    {
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Casseroles',
            'slug' => 'casseroles',
            'is_active' => true,
        ]);

        $this->post(route('admin.products.store'), $this->productPayload($category, [
            'main_image' => $this->image('main.png'),
            'images' => [
                $this->image('secondary-1.png'),
                $this->image('secondary-2.png'),
            ],
        ]))->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('sku', 'CAS-001')->firstOrFail();
        $images = $product->images()->get();
        $primary = $images->firstWhere('is_primary', true);

        $this->assertCount(3, $images);
        $this->assertNotNull($primary);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee($primary->url(), false);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee($primary->url(), false);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($primary->url(), false);
    }

    public function test_product_cannot_have_more_than_six_images(): void
    {
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Casseroles',
            'slug' => 'casseroles',
            'is_active' => true,
        ]);

        $product = Product::create($this->productAttributes($category));

        for ($i = 1; $i <= 6; $i++) {
            $product->images()->create([
                'path' => $this->image("image-{$i}.png")->store('products', 'public'),
                'is_primary' => $i === 1,
                'position' => $i,
            ]);
        }

        // Remplacer l'image principale ne doit pas compter comme une image en plus.
        $this->put(route('admin.products.update', $product), $this->productPayload($category, [
            'main_image' => $this->image('replacement.png'),
        ]))->assertRedirect(route('admin.products.index'));

        $this->assertSame(6, $product->images()->count());

        $this->put(route('admin.products.update', $product), $this->productPayload($category, [
            'images' => [$this->image('seventh.png')],
        ]))->assertSessionHasErrors('images');

        $this->assertSame(6, $product->images()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function productPayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'name' => 'Casserole inox 24 cm',
            'slug' => 'casserole-inox-24-cm',
            'sku' => 'CAS-001',
            'price' => 249,
            'initial_stock' => 0,
            'low_stock_threshold' => 4,
            'is_active' => '1',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function productAttributes(Category $category): array
    {
        return [
            'category_id' => $category->id,
            'name' => 'Casserole inox 24 cm',
            'slug' => 'casserole-inox-24-cm',
            'sku' => 'CAS-001',
            'price' => 249,
            'stock_quantity' => 0,
            'low_stock_threshold' => 4,
            'is_active' => true,
        ];
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }
}
