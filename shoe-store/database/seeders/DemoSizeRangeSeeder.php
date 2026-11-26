<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Size;
use Illuminate\Database\Seeder;

class DemoSizeRangeSeeder extends Seeder
{
    public function run(): void
    {
        $sizes = collect(range(36, 45))->mapWithKeys(fn (int $number) => [$number => Size::firstOrCreate(['name' => (string) $number])]);

        Product::where('is_demo', true)->with(['variants.size', 'variants.color'])->chunkById(50, function ($products) use ($sizes) {
            foreach ($products as $product) {
                // Extend existing demo colors only. Stock and merchant products are never changed.
                foreach ($product->variants->groupBy('color_id') as $colorVariants) {
                    $reference = $colorVariants->first();
                    foreach ($sizes as $sizeNumber => $size) {
                        if ($colorVariants->contains('size_id', $size->id)) {
                            continue;
                        }
                        $product->variants()->firstOrCreate(
                            ['size_id' => $size->id, 'color_id' => $reference->color_id],
                            ['sku' => 'SOLE-SIZE-'.$product->id.'-'.$reference->color_id.'-'.$sizeNumber, 'price' => $reference->price, 'stock' => 0, 'low_stock_threshold' => 5, 'is_active' => true],
                        );
                    }
                }
            }
        });
    }
}
