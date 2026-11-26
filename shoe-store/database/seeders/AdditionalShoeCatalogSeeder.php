<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AdditionalShoeCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $manifest = json_decode(file_get_contents(public_path('assets/catalog/additions/sources.json')), true, 512, JSON_THROW_ON_ERROR);
        $photos = collect($manifest)->keyBy('slug');
        $items = [
            ['air-jordan-1-bloodline', 'Air Jordan 1 Bloodline', 'Nike', 'Sneaker', 1890000],
            ['nike-dunk-low', 'Nike Dunk Low', 'Nike', 'Sneaker', 1590000],
            ['adidas-samba-og', 'adidas Samba OG', 'Adidas', 'Giày casual', 1390000],
            ['new-balance-990', 'New Balance 990', 'New Balance', 'Giày chạy bộ', 2190000],
            ['converse-one-star', 'Converse One Star', 'Converse', 'Giày casual', 1090000],
            ['asics-gel-kayano-19', 'ASICS GEL-Kayano 19', 'ASICS', 'Giày chạy bộ', 1790000],
            ['onitsuka-mexico-66', 'Onitsuka Tiger Mexico 66', 'Onitsuka Tiger', 'Giày casual', 1490000],
            ['nike-cortez', 'Nike Cortez', 'Nike', 'Giày casual', 1290000],
            ['adidas-superstar', 'adidas Superstar', 'Adidas', 'Sneaker', 1390000],
            ['puma-suede-red', 'PUMA Suede', 'Puma', 'Giày casual', 1290000],
            ['adidas-stan-smith-80s', 'adidas Stan Smith 80s', 'Adidas', 'Giày casual', 1490000],
            ['new-balance-2002r', 'New Balance 2002R', 'New Balance', 'Giày chạy bộ', 2190000],
            ['nike-air-max-90', 'Nike Air Max 90', 'Nike', 'Sneaker', 1890000],
            ['reebok-pump-omni', 'Reebok Pump Omni', 'Reebok', 'Sneaker', 1690000],
            ['nike-air-force-1', 'Nike Air Force 1', 'Nike', 'Sneaker', 1690000],
            ['adidas-gazelle-indoor', 'adidas Gazelle Indoor', 'Adidas', 'Giày casual', 1490000],
            ['nike-air-jordan-iv', 'Nike Air Jordan IV', 'Nike', 'Sneaker', 2190000],
            ['asics-gel-lyte-iii', 'ASICS Gel Lyte III', 'ASICS', 'Giày chạy bộ', 1690000],
        ];
        foreach ($items as [$slug, $name, $brand, $category, $price]) {
            $photo = $photos->get($slug);
            if (! $photo || ! is_file(public_path('assets/catalog/additions/'.$photo['file']))) {
                throw new RuntimeException('Thiếu ảnh hoặc nguồn cho sản phẩm: '.$slug);
            }
            DB::transaction(function () use ($slug, $name, $brand, $category, $price, $photo) {
                $brandId = Brand::firstOrCreate(['name' => $brand])->id;
                $product = Product::firstOrCreate(['name' => $name, 'brand_id' => $brandId], [
                    'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'description' => 'Sản phẩm minh họa đồ án. Ảnh chụp mẫu giày thật từ Wikimedia Commons; màu sắc, chất liệu, giá và size bán là dữ liệu demo, không xác nhận SKU thương mại. Vui lòng xác nhận với cửa hàng trước khi đặt.',
                    'is_active' => true, 'is_demo' => true,
                ]);
                // Never alter products edited by a merchant; only seed newly created demo rows.
                if (! $product->wasRecentlyCreated) {
                    return;
                }
                $path = 'product-images/'.hash('sha256', 'sole-additional-'.$slug).'.'.pathinfo($photo['file'], PATHINFO_EXTENSION);
                if (! Storage::disk('public')->put($path, file_get_contents(public_path('assets/catalog/additions/'.$photo['file'])))) {
                    throw new RuntimeException('Không thể lưu ảnh: '.$slug);
                }
                $product->images()->create(['path' => $path, 'sort_order' => 0, 'is_illustration' => false]);
                $size = Size::firstOrCreate(['name' => '40']);
                $color = Color::firstOrCreate(['name' => 'Trắng']);
                $product->variants()->create(['sku' => 'SOLE-EXTRA-'.strtoupper(str_replace('-', '', $slug)), 'size_id' => $size->id, 'color_id' => $color->id, 'price' => $price, 'is_active' => true]);
            }, 3);
        }
    }
}
