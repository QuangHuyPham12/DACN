<?php

namespace App\Console\Commands;

use App\Services\DemoCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CatalogSync extends Command
{
    protected $signature = 'store:catalog-sync';

    protected $description = 'Bổ sung nội dung và ảnh cho các mẫu demo gốc; không thay đổi giá, tồn hoặc chứng từ';

    public function handle(DemoCatalog $catalog): int
    {
        if (! app()->environment('testing')) {
            $backup = 'backups/catalog-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
            $snapshot = collect(['categories', 'products', 'product_images'])->mapWithKeys(fn ($table) => [$table => DB::table($table)->get()]);
            if (! Storage::disk('local')->put($backup, $snapshot->toJson(JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))) {
                $this->error('Chưa sao lưu được danh mục. Dừng cập nhật.');

                return self::FAILURE;
            }
            $this->line('Đã sao lưu riêng danh mục trong storage/app/private/'.$backup);
        }
        $result = $catalog->sync();
        $this->info('Đã cập nhật '.$result['products'].' mẫu demo, thêm '.$result['images_added'].' ảnh minh họa; bỏ qua '.$result['skipped'].' mẫu có nội dung riêng.');

        return self::SUCCESS;
    }
}
