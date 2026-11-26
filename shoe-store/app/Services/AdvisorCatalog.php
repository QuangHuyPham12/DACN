<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Support\Str;

/** Read-only public data. No account, order, employee or payment records. */
class AdvisorCatalog
{
    public function productReference(?int $id): ?array
    {
        return $id ? Product::where('is_active', true)->find($id, ['id', 'name', 'brand_id', 'category_id'])?->toArray() : null;
    }

    public function knowledge(): array
    {
        $offers = Coupon::where('is_active', true)->get()->filter(fn ($c) => $c->availableFor(max(1, $c->minimum_order)))->take(5);

        return [
            'currency' => 'VND',
            'brands' => Brand::orderBy('id')->get(['id', 'name'])->toArray(),
            'categories' => Category::orderBy('id')->get(['id', 'name'])->toArray(),
            'colors' => Color::orderBy('id')->get(['id', 'name'])->toArray(),
            'sizes' => Size::orderBy('id')->pluck('name')->all(),
            'product_index' => Product::where('is_active', true)->orderBy('id')->limit(200)->get(['id', 'name', 'brand_id', 'category_id'])->toArray(),
            'product_index_is_complete' => Product::where('is_active', true)->count() <= 200,
            'shipping' => ['fee_vnd' => config('store.shipping_fee'), 'free_from_before_discount_vnd' => config('store.free_shipping_from'), 'delivery_estimate' => null, 'tracking' => 'Khách xem liên kết riêng hoặc Tài khoản & đơn hàng. Vị trí/vận đơn do nhân viên cập nhật, chưa có GPS/API hãng vận chuyển.'],
            'payment' => ['methods' => ['COD', 'VietQR khi đã cấu hình ngân hàng'], 'qr_hold_minutes' => config('store.qr_hold_minutes'), 'verification' => 'Báo đã chuyển khoản chỉ gửi thông báo. Nhân viên kiểm tra sao kê trước khi xác nhận nhận tiền. Đơn QR chưa báo chuyển, chưa thu và chưa xác nhận có thể tự hết hạn.'],
            'returns' => 'Khách đăng nhập gửi yêu cầu đổi size/trả hàng từ đơn hoàn tất trong tài khoản và xem phản hồi. Chấp thuận yêu cầu chưa hoàn tiền. Cửa hàng kiểm tra hàng, lập phiếu trả toàn bộ đơn; tiền hoàn là tiền hàng sau giảm, không gồm phí giao. Đổi size xử lý bằng trả đơn và lập đơn mới, chưa trả từng dòng. Chưa xác nhận số ngày đổi trả cố định.',
            'cancelled_prepaid_orders' => 'Đơn hủy đã thu tiền cần cửa hàng đối soát và hoàn toàn bộ số đã thu, gồm phí giao; chat không xác nhận chuyển hoặc hoàn tiền.',
            'accounts' => 'Có đăng ký, đăng nhập, yêu thích, lịch sử đơn của tài khoản. Quên mật khẩu gửi liên kết một lần, hạn 60 phút; email cần SMTP thật. Đặt COD không bắt buộc đăng nhập. Không gửi mật khẩu vào chat.',
            'reviews' => 'Chỉ tài khoản có đơn hoàn tất chứa sản phẩm mới đánh giá. Đánh giá mới/chỉnh sửa cần admin duyệt.',
            'size_advice' => 'Đo cả hai chân từ gót tới ngón dài nhất, dùng số lớn hơn. Bảng size là tham khảo; phải đối chiếu hãng/mẫu và form, không bảo đảm vừa từ một số đo.',
            'authenticity_warranty' => 'Các mẫu có is_demo=true là dữ liệu mô phỏng, thông số và hình minh họa chưa được hãng xác nhận. Không suy diễn thông số hãng từ tên thương mại. Chưa có chứng từ xác nhận chính hãng, xuất xứ, bảo hành hoặc chứng nhận hiệu năng; không tự hứa.',
            'coupons' => $offers->map(fn ($c) => $c->only(['code', 'name', 'type', 'value', 'minimum_order', 'maximum_discount']))->values()->all(),
            'coupon_rule' => 'Một mã mỗi đơn; PHP kiểm tra lại điều kiện, hạn và lượt dùng khi đặt. Chat không cấp mã mới.',
        ];
    }

    public function search(array $preferences, array $ids = [], ?string $name = null, string $sort = 'price_asc'): array
    {
        $filter = fn ($q) => $q->where('is_active', true)->whereColumn('stock', '>', 'reserved_stock')
            ->when(isset($preferences['size']), fn ($q) => $q->whereHas('size', fn ($s) => $s->where('name', $preferences['size'])))
            ->when(isset($preferences['min_price']), fn ($q) => $q->where('price', '>=', $preferences['min_price']))
            ->when(isset($preferences['max_price']), fn ($q) => $q->where('price', '<=', $preferences['max_price']))
            ->when(! empty($preferences['color_id']), fn ($q) => $q->where('color_id', $preferences['color_id']));
        $query = Product::where('is_active', true)->whereHas('variants', $filter)
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->when($name, fn ($q) => $q->where('name', 'like', '%'.$name.'%'))
            ->when(! empty($preferences['brand_ids']), fn ($q) => $q->whereIn('brand_id', $preferences['brand_ids']))
            ->when(! empty($preferences['excluded_brand_ids']), fn ($q) => $q->whereNotIn('brand_id', $preferences['excluded_brand_ids']))
            ->when(! empty($preferences['category_ids']), fn ($q) => $q->whereIn('category_id', $preferences['category_ids']))
            ->with(['brand', 'images', 'variants' => fn ($q) => $filter($q)->with(['size', 'color'])->orderBy('price')->orderBy('id')])
            ->withMin(['variants as matching_price' => $filter], 'price');
        $products = $query->orderBy('matching_price', $sort === 'price_desc' ? 'desc' : 'asc')->orderBy('id')->limit(4)->get();

        return $products->map(function ($product) {
            $variant = $product->variants->first();

            return [
                'id' => $product->id, 'name' => $product->name, 'brand' => $product->brand->name,
                'price' => (int) $variant->price, 'size' => $variant->size->name, 'color' => $variant->color->name,
                'stock' => $variant->available_stock, 'sizes' => $product->variants->pluck('size.name')->unique()->values()->all(),
                'url' => route('shop.product', ['product' => $product, 'variant' => $variant->id]), 'image_url' => $product->image_url,
            ];
        })->all();
    }

    public function details(array $ids): array
    {
        return Product::where('is_active', true)->whereIn('id', $ids)
            ->withCount(['variants as active_variant_count' => fn ($q) => $q->where('is_active', true)])
            ->with(['brand', 'category', 'variants' => fn ($q) => $q->where('is_active', true)->with(['size', 'color'])->orderBy('id')->limit(25)])
            ->limit(4)->get()->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'brand' => $p->brand->name, 'category' => $p->category->name,
                'is_demo' => $p->is_demo,
                'specification_source' => $p->is_demo ? 'Thông số mô phỏng của đồ án, chưa được hãng xác nhận' : 'Nội dung do cửa hàng nhập; chưa được AI kiểm chứng',
                'description' => Str::limit($p->description ?? '', 1200, ''),
                'material' => $p->material ? Str::limit($p->material, 500, '') : null,
                'fit_note' => $p->fit_note ? Str::limit($p->fit_note, 500, '') : null,
                'care_note' => $p->care_note ? Str::limit($p->care_note, 500, '') : null,
                'size_note' => $p->size_note ? Str::limit($p->size_note, 500, '') : null,
                'variants' => $p->variants->take(25)->map(fn ($v) => ['size' => $v->size->name, 'color' => $v->color->name, 'price_vnd' => (int) $v->price, 'available' => max(0, $v->available_stock)])->all(),
                'variants_truncated' => $p->active_variant_count > 25,
            ])->all();
    }

    public function publicCards(array $cards): array
    {
        return array_map(fn ($card) => array_diff_key($card, array_flip(['url', 'image_url'])), $cards);
    }
}
