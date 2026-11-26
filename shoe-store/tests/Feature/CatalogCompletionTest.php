<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\AdvisorCatalog;
use App\Services\DemoCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_catalog_has_curated_categories_complete_demo_specs_and_deliverable_images(): void
    {
        Storage::fake('public');
        $this->seed();
        $this->assertDatabaseCount('products', 42);
        $this->assertDatabaseCount('product_images', 66);
        $this->assertDatabaseCount('categories', 5);
        foreach (app(DemoCatalog::class)->entries() as $entry) {
            $product = Product::where('name', $entry['name'])->firstOrFail();
            $this->assertSame($entry['category'], $product->category->name);
            $this->assertTrue($product->is_demo);
            foreach (['description', 'material', 'fit_note', 'care_note', 'size_note'] as $field) {
                $this->assertNotEmpty($product->$field);
            }
            foreach ($product->images as $image) {
                $this->assertFalse($image->is_illustration);
                Storage::disk('public')->assertExists($image->path);
            }
        }
        $product = Product::firstOrFail();
        $this->get(route('shop.product', $product))->assertOk()->assertSee('Thông số mô phỏng')->assertDontSee('Ảnh DEMO hoặc tham khảo');
        $this->get($product->image_url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertTrue(app(AdvisorCatalog::class)->details([$product->id])[0]['is_demo']);
    }

    public function test_sync_repairs_legacy_only_and_preserves_custom_content_prices_stock_and_documents(): void
    {
        Storage::fake('public');
        $this->seed();
        $product = Product::where('name', 'Court Vision Low')->firstOrFail();
        $product->update(['is_demo' => false, 'category_id' => Category::where('name', 'Giày chạy bộ')->firstOrFail()->id,
            'description' => DemoCatalog::LEGACY_DESCRIPTION, 'material' => null]);
        $custom = Product::where('name', 'Chuck 70 Canvas')->firstOrFail();
        $custom->update(['description' => 'Nội dung riêng đã xác minh', 'material' => 'Chất liệu cửa hàng tự nhập']);
        $before = collect(['product_variants', 'sales_orders', 'sales_order_items', 'payments', 'inventory_movements', 'purchase_orders'])
            ->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()->toJson()])->all();
        $result = app(DemoCatalog::class)->sync();
        $this->assertSame(0, $result['images_added']);
        $this->assertSame('Sneaker', $product->fresh()->category->name);
        $this->assertNotEmpty($product->fresh()->material);
        $this->assertSame('Nội dung riêng đã xác minh', $custom->fresh()->description);
        $this->assertSame('Chất liệu cửa hàng tự nhập', $custom->fresh()->material);
        $product->update(['category_id' => Category::where('name', 'Giày casual')->firstOrFail()->id]);
        app(DemoCatalog::class)->sync();
        $this->assertSame('Giày casual', $product->fresh()->category->name);
        $this->assertDatabaseCount('product_images', 66);
        foreach ($before as $table => $data) {
            $this->assertSame($data, DB::table($table)->orderBy('id')->get()->toJson(), $table);
        }
    }

    public function test_sync_does_not_adopt_real_products_with_the_same_name_or_replace_uploaded_photos(): void
    {
        Storage::fake('public');
        $brand = Brand::create(['name' => 'Nike']);
        $category = Category::create(['name' => 'Danh mục riêng']);
        $product = Product::create(['name' => 'Court Vision Low', 'brand_id' => $brand->id, 'category_id' => $category->id, 'description' => 'Thông tin thực riêng', 'is_active' => true]);
        $product->images()->create(['path' => 'product-images/real.png']);
        app(DemoCatalog::class)->sync();
        $this->assertFalse($product->fresh()->is_demo);
        $this->assertSame($category->id, $product->fresh()->category_id);
        $this->assertDatabaseCount('product_images', 1);
        $product->update(['is_demo' => true]);
        app(DemoCatalog::class)->sync();
        $this->assertDatabaseCount('product_images', 1);
        $this->assertSame('product-images/real.png', $product->images()->first()->path);
    }

    public function test_readiness_command_does_not_contact_services_or_expose_secrets(): void
    {
        Http::preventStrayRequests();
        Mail::fake();
        config(['advisor.api_key' => 'hidden-ai-key', 'payment.bank_bin' => '970436', 'payment.bank_name' => 'Demo bank',
            'payment.account_number' => '1234567890', 'payment.account_name' => 'DEMO USER',
            'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.provider.test',
            'mail.mailers.smtp.username' => 'user', 'mail.mailers.smtp.password' => 'hidden-smtp-password', 'mail.from.address' => 'store@sole.test']);
        $this->artisan('store:services-status')->expectsOutputToContain('chưa xác minh')
            ->doesntExpectOutputToContain('hidden-ai-key')->doesntExpectOutputToContain('1234567890')
            ->doesntExpectOutputToContain('hidden-smtp-password')->assertSuccessful();
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }
}
