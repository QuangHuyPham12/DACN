<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoCatalog
{
    public const LEGACY_DESCRIPTION = 'Thiết kế dễ phối đồ cho nhịp sống hằng ngày. Phom giày gọn gàng, đế êm và bảng màu trung tính. Chọn đúng kích cỡ và màu sắc trong các lựa chọn bên dưới. Sản phẩm và hình minh họa dùng cho dữ liệu demo đồ án.';

    private ?array $webPhotoManifest = null;

    public function entries(): array
    {
        return json_decode(file_get_contents(database_path('data/shoe_catalog.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Only missing content / original seed description is replaced; no business rows are edited. */
    public function sync(): array
    {
        $result = ['products' => 0, 'images_added' => 0, 'skipped' => 0];
        foreach ($this->entries() as $entry) {
            $product = Product::where('name', $entry['name'])->whereHas('brand', fn ($q) => $q->where('name', $entry['brand']))->first();
            if (! $product) {
                continue;
            }
            DB::transaction(function () use ($product, $entry, &$result) {
                $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                if (! $product->is_demo && $product->description !== self::LEGACY_DESCRIPTION) {
                    $result['skipped']++;

                    return;
                }
                // Once migrated, preserve any later administrator classification changes.
                if (! $product->is_demo) {
                    $product->category_id = Category::firstOrCreate(['name' => $entry['category']])->id;
                }
                foreach (['description', 'material', 'fit_note', 'care_note', 'size_note'] as $field) {
                    if (blank($product->$field) || ($field === 'description' && $product->$field === self::LEGACY_DESCRIPTION)) {
                        $product->$field = $entry[$field];
                    }
                }
                $product->is_demo = true;
                $product->save();
                $images = $product->images()->get();
                if (! $images->contains(fn ($image) => ! $image->is_illustration)) {
                    // Old vector/reference rows belong to this demo catalog only; uploads stay untouched.
                    foreach ($images as $image) {
                        Storage::disk('public')->delete($image->path);
                        $image->delete();
                    }
                    foreach ($this->webPhotos($entry['slug']) as $index => $photo) {
                        $source = public_path('assets/catalog/photos/'.$photo);
                        $extension = pathinfo($photo, PATHINFO_EXTENSION);
                        // Media route deliberately accepts alphanumeric basenames only.
                        $path = 'product-images/'.hash('sha256', 'sole-web-photo-'.$entry['slug'].'-'.$photo).'.'.$extension;
                        if (! is_file($source) || ! Storage::disk('public')->put($path, file_get_contents($source))) {
                            throw new RuntimeException('Không thể cài ảnh web: '.$entry['slug']);
                        }
                        $product->images()->create(['path' => $path, 'sort_order' => $index, 'is_illustration' => false]);
                        $result['images_added']++;
                    }
                }
                $result['products']++;
            }, 3);
        }

        return $result;
    }

    /** @return array<int, string> */
    private function webPhotos(string $slug): array
    {
        $this->webPhotoManifest ??= json_decode(
            file_get_contents(public_path('assets/catalog/photos/sources.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $entry = collect($this->webPhotoManifest)->firstWhere('slug', $slug);
        $photos = [$entry['images']['side']['file'] ?? null, $entry['images']['top']['file'] ?? null];
        if (! $entry || count(array_filter($photos)) !== 2 || collect($photos)->contains(fn ($photo) => basename($photo) !== $photo)) {
            throw new RuntimeException('Thiếu manifest ảnh web: '.$slug);
        }

        return $photos;
    }
}
