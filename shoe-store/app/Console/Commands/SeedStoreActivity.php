<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\StoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SeedStoreActivity extends Command
{
    protected $signature = 'store:seed-activity {--recent : Chỉ thêm doanh thu mẫu cho 7 ngày gần nhất}';

    protected $description = 'Tạo giao dịch mẫu có trạng thái, thanh toán và vận chuyển để trình bày khu vực quản trị';

    public function handle(StoreService $store): int
    {
        if (! $this->option('recent') && DB::table('sales_orders')->where('note', 'like', 'SOLE activity demo %')->exists()) {
            $this->warn('Dữ liệu giao dịch mẫu đã có, không tạo trùng.');

            return self::SUCCESS;
        }

        $admin = User::where('role', 'admin')->first();
        $staff = User::where('role', 'staff')->first() ?? $admin;
        $variants = ProductVariant::with('product')->where('is_active', true)->whereHas('product', fn ($query) => $query->where('is_active', true))->orderBy('id')->get();
        if (! $admin || ! $staff || $variants->count() < 12) {
            $this->error('Cần có ít nhất một admin, một nhân viên và 12 SKU đang bán trước khi tạo dữ liệu.');

            return self::FAILURE;
        }

        $supplier = Supplier::firstOrCreate(
            ['email' => 'activity-supplier@sole.vn'],
            ['name' => 'Kho phân phối SOLE', 'phone' => '02873001234', 'address' => 'Quận 1, TP. Hồ Chí Minh'],
        );
        $customers = collect([
            'Nguyễn Khánh Linh', 'Trần Quốc Bảo', 'Lê Nhật Minh', 'Phạm Gia Hân', 'Võ Thanh Phúc', 'Đặng Bảo Ngọc',
            'Hoàng Minh Khang', 'Bùi Thảo Vy', 'Nguyễn Thành Đạt', 'Trần Mai Anh', 'Lý Quang Huy', 'Đoàn Như Quỳnh',
        ])->map(function (string $name, int $index) {
            return Customer::firstOrCreate(
                ['email' => 'activity-customer-'.($index + 1).'@sole.vn'],
                ['name' => $name, 'phone' => '0938'.str_pad((string) (120000 + $index), 6, '0', STR_PAD_LEFT), 'address' => 'Địa chỉ giao mẫu '.($index + 1).', TP. Hồ Chí Minh'],
            );
        });

        $this->refreshSampleCopy();

        if ($this->option('recent')) {
            return $this->seedRecentSales($store, $staff, $variants, $customers);
        }

        $base = now()->startOfDay();
        try {
            // Restock first so all later demo orders obey the same inventory rules as real orders.
            foreach ($variants->chunk(18) as $batchIndex => $batch) {
                Carbon::setTestNow($base->copy()->subDays(45 - $batchIndex * 3)->setTime(8, 30));
                $purchase = $store->createPurchase([
                    'supplier_id' => $supplier->id,
                    'note' => 'Bổ sung kho tháng này · SOLE activity demo '.($batchIndex + 1),
                    'items' => $batch->map(fn (ProductVariant $variant) => [
                        'variant_id' => $variant->id,
                        'quantity' => 16 + ($variant->id % 10),
                        'unit_cost' => (int) floor($variant->price * 0.58),
                    ])->values()->all(),
                ], $admin);
                $store->confirmPurchase($purchase, $admin);
            }

            for ($index = 0; $index < 42; $index++) {
                Carbon::setTestNow($base->copy()->subDays(32 - intdiv($index, 2))->setTime(9 + ($index % 8), 10 + ($index % 4) * 10));
                $customer = $customers[$index % $customers->count()];
                $online = $index % 3 === 0;
                $order = $store->createSale([
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                    'shipping_address' => $customer->address,
                    'note' => 'SOLE activity demo '.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'items' => [
                        ['variant_id' => $variants[($index * 3) % $variants->count()]->id, 'quantity' => 1],
                        ['variant_id' => $variants[($index * 3 + 7) % $variants->count()]->id, 'quantity' => $index % 5 === 0 ? 2 : 1],
                    ],
                ], $online ? null : $staff, $online ? 'online' : 'pos');

                if (! $online) {
                    $store->completeSale($order, $staff, $index % 4 === 0 ? 'bank_transfer' : 'cash');

                    continue;
                }

                if ($index % 9 === 0) {
                    $store->cancelSale($order);

                    continue;
                }

                $store->advanceDelivery($order, $staff, 'confirmed');
                $store->advanceDelivery($order, $staff, 'packing');
                if ($index % 6 === 0) {
                    // Leave several orders being packed so staff has current work on the dashboard.
                    continue;
                }
                $tracking = 'GHN'.now()->format('ymd').str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
                $store->advanceDelivery($order, $staff, 'shipping', $tracking);
                $store->updateShipment($order, $staff, [
                    'shipping_carrier' => 'Giao Hàng Nhanh',
                    'tracking_number' => $tracking,
                    'delivery_location' => $index % 4 === 0 ? 'Điểm trung chuyển Quận 3' : 'Bưu cục giao hàng',
                    'delivery_note' => 'Đơn mẫu phục vụ màn hình quản trị',
                ]);
                if ($index % 4 !== 0) {
                    $store->advanceDelivery($order, $staff, 'delivered');
                    $store->completeSale($order, $staff, 'cash');
                }
            }
        } finally {
            Carbon::setTestNow();
        }

        $this->info('Đã tạo 42 đơn bán, khách hàng mẫu, phiếu nhập kho và các trạng thái giao hàng/thanh toán.');

        return self::SUCCESS;
    }

    private function seedRecentSales(StoreService $store, User $staff, $variants, $customers): int
    {
        if (DB::table('sales_orders')->where('note', 'like', 'SOLE recent orders %')->exists()) {
            $this->warn('Doanh thu mẫu 7 ngày gần nhất đã có, không tạo trùng.');

            return self::SUCCESS;
        }

        try {
            foreach (range(6, 0) as $daysAgo) {
                foreach (range(0, 2) as $sequence) {
                    Carbon::setTestNow(today()->subDays($daysAgo)->setTime(9 + $sequence * 4, 20));
                    $index = ($daysAgo * 3) + $sequence;
                    $customer = $customers[$index % $customers->count()];
                    $order = $store->createSale([
                        'customer_id' => $customer->id,
                        'customer_name' => $customer->name,
                        'customer_phone' => $customer->phone,
                        'shipping_address' => $customer->address,
                        'note' => 'SOLE recent orders '.now()->format('Ymd').'-'.($sequence + 1),
                        'items' => [
                            ['variant_id' => $variants[($index * 5) % $variants->count()]->id, 'quantity' => 1],
                            ['variant_id' => $variants[($index * 5 + 11) % $variants->count()]->id, 'quantity' => $sequence + 1],
                        ],
                    ], $sequence === 2 ? null : $staff, $sequence === 2 ? 'online' : 'pos');
                    if ($sequence === 2) {
                        $store->advanceDelivery($order, $staff, 'confirmed');
                        $store->advanceDelivery($order, $staff, 'packing');
                        if ($daysAgo % 2 === 0) {
                            $store->advanceDelivery($order, $staff, 'shipping', 'GHN'.now()->format('ymd').str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT));
                        }
                    } else {
                        $store->completeSale($order, $staff, $sequence === 0 ? 'cash' : 'bank_transfer');
                    }
                }
            }
        } finally {
            Carbon::setTestNow();
        }

        $this->info('Đã thêm 21 đơn trong 7 ngày gần nhất: 14 hoàn tất và 7 đơn online đang xử lý.');

        return self::SUCCESS;
    }

    private function refreshSampleCopy(): void
    {
        Customer::where('email', 'khach@sole.vn')->update(['name' => 'Nguyễn Minh Anh']);
        SupportRequest::where('reason', 'like', '%DEMO%')->update([
            'reason' => 'Đôi giày size 39 hơi chật ở phần mũi. Tôi muốn đổi sang size 40 nếu cửa hàng còn hàng. Sản phẩm còn nguyên hộp và chưa sử dụng.',
            'staff_reply' => 'Cửa hàng đã tiếp nhận yêu cầu đổi size. Chúng tôi đang kiểm tra tồn size 40 và sẽ liên hệ xác nhận phương án gửi lại hàng.',
        ]);
        $ticket = SupportRequest::with('account.customer')->where('sales_order_id', 34)->first();
        $ticket?->account?->customer?->update(['name' => 'Nguyễn Minh Anh']);
        DB::table('sales_orders')->where('id', 34)->update([
            'customer_name' => 'Nguyễn Minh Anh',
            'customer_phone' => '0901234567',
            'shipping_address' => '123 Nguyễn Trãi, Quận 1, TP. Hồ Chí Minh',
            'note' => 'Đơn hàng đã giao; khách liên hệ để đổi size phù hợp hơn.',
        ]);
    }
}
