<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Services\ShoeAdvisor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerShoppingTest extends TestCase
{
    use RefreshDatabase;

    private Product $nike;

    private Product $adidas;

    private ProductVariant $choice;

    protected function setUp(): void
    {
        parent::setUp();
        config(['advisor.api_key' => null]);
        Http::preventStrayRequests();
        $category = Category::create(['name' => 'Sneaker']);
        $white = Color::create(['name' => 'Trắng']);
        $black = Color::create(['name' => 'Đen']);
        $nikeBrand = Brand::create(['name' => 'Nike']);
        $adidasBrand = Brand::create(['name' => 'Adidas']);
        $this->nike = Product::create(['name' => 'Court Everyday', 'brand_id' => $nikeBrand->id, 'category_id' => $category->id, 'is_active' => true]);
        $this->adidas = Product::create(['name' => 'Daily Adidas', 'brand_id' => $adidasBrand->id, 'category_id' => $category->id, 'is_active' => true]);
        foreach ([39, 40, 41] as $size) {
            Size::create(['name' => (string) $size]);
        }
        $this->variant($this->nike, '39', $white->id, 600000, 2, 2);
        $this->choice = $this->variant($this->nike, '40', $black->id, 900000, 5, 2);
        $this->variant($this->nike, '41', $white->id, 1200000, 3);
        $this->variant($this->adidas, '40', $white->id, 800000, 4);
    }

    private function variant(Product $product, string $size, int $color, int $price, int $stock, int $reserved = 0): ProductVariant
    {
        $variant = $product->variants()->create(['sku' => 'TEST-'.$product->id.'-'.$size, 'size_id' => Size::where('name', $size)->firstOrFail()->id, 'color_id' => $color, 'price' => $price, 'is_active' => true]);
        $variant->forceFill(['stock' => $stock, 'reserved_stock' => $reserved])->save();

        return $variant;
    }

    public function test_customer_catalog_brands_and_login_pages_are_public_and_show_navigation(): void
    {
        foreach (['/', '/san-pham', '/thuong-hieu', '/tai-khoan/dang-nhap', '/tai-khoan/dang-ky'] as $url) {
            $this->get($url)->assertOk()->assertSee('SOLE Assistant')->assertSee('Đăng nhập')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=()')
                ->assertHeader('Content-Security-Policy', "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'; connect-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'");
        }
        $this->get('/thuong-hieu')->assertSee('Nike')->assertSee('Adidas')->assertSee('600.000đ');
        $this->get('/san-pham?brand_id='.$this->nike->brand_id)->assertViewHas('products', fn ($products) => $products->total() === 1 && $products->first()->id === $this->nike->id);
    }

    public function test_public_cart_writes_are_rate_limited(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertContains('throttle:20,1', $routes->getByName('shop.coupon')->gatherMiddleware());
        $this->assertContains('throttle:30,1', $routes->getByName('shop.cart.add')->gatherMiddleware());
        $this->assertContains('throttle:30,1', $routes->getByName('shop.cart.update')->gatherMiddleware());
    }

    public function test_catalog_sorts_and_displays_prices_for_the_matching_size(): void
    {
        $size = Size::where('name', '40')->firstOrFail();
        $this->get('/san-pham?size_id='.$size->id.'&sort=price_asc&in_stock=1')
            ->assertOk()->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$this->adidas->id, $this->nike->id] && (int) $products->last()->variants_min_price === 900000);
        $this->get('/san-pham?size_id='.$size->id.'&color_id='.$this->choice->color_id)->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 1);
        $otherSize = Size::where('name', '41')->firstOrFail();
        $this->get('/san-pham?size_id='.$otherSize->id.'&color_id='.$this->choice->color_id)->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 0);
    }

    public function test_advisor_matches_brand_size_budget_and_reserved_stock_on_one_variant(): void
    {
        $response = $this->postJson('/tu-van', ['message' => 'Tư vấn Nike size 40 dưới 1 triệu']);
        $response->assertOk()->assertJsonPath('mode', 'catalog')->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.id', $this->nike->id)->assertJsonPath('products.0.price', 900000)
            ->assertJsonPath('products.0.size', '40')->assertJsonPath('products.0.color', 'Đen')->assertJsonPath('products.0.stock', 3);
        $this->assertStringContainsString('variant='.$this->choice->id, $response->json('products.0.url'));
        $this->postJson('/tu-van', ['message' => 'Chỉ size 39'])->assertOk()->assertJsonCount(0, 'products');
        Http::assertNothingSent();
    }

    public function test_follow_up_preserves_preferences_and_explicit_reset_clears_them(): void
    {
        $this->postJson('/tu-van', ['message' => 'Nike size 41 dưới 1 triệu'])->assertJsonCount(0, 'products');
        $this->postJson('/tu-van', ['message' => 'Không giới hạn giá'])->assertJsonCount(1, 'products')->assertJsonPath('products.0.price', 1200000);
        $this->postJson('/tu-van', ['message' => 'Bỏ hết tiêu chí'])->assertJsonCount(2, 'products');
        $this->deleteJson('/tu-van')->assertOk()->assertJsonPath('cleared', true);
        $this->getJson('/tu-van')->assertOk()->assertJsonPath('messages', []);
    }

    public function test_vietnamese_money_notation_and_range_do_not_confuse_size_or_black_color(): void
    {
        $service = app(ShoeAdvisor::class);
        foreach (['800k' => 800000, '1tr5' => 1500000, '1,5 triệu' => 1500000, '1 triệu rưỡi' => 1500000, '1.000.000đ' => 1000000, '900 nghìn' => 900000] as $budget => $expected) {
            $result = $service->answer('Tư vấn giày tầm '.$budget);
            $this->assertSame($expected, $result['preferences']['max_price'], $budget);
            $this->assertArrayNotHasKey('min_price', $result['preferences']);
        }
        $result = $service->answer('Nike từ 700k đến 1tr5');
        $this->assertSame(700000, $result['preferences']['min_price']);
        $this->assertSame(1500000, $result['preferences']['max_price']);
        $this->assertArrayNotHasKey('color_id', $result['preferences']);
        $this->assertCount(1, $result['answer']['products']);
    }

    public function test_advisor_filters_color_and_exclusions_and_does_not_show_inactive_products(): void
    {
        $this->postJson('/tu-van', ['message' => 'Size 40 màu trắng, không chọn Nike'])->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.id', $this->adidas->id);
        $this->adidas->update(['is_active' => false]);
        $this->postJson('/tu-van', ['message' => 'Có mẫu nào?'])->assertJsonCount(0, 'products');
    }

    public function test_contextual_product_advice_only_uses_public_active_products(): void
    {
        $this->postJson('/tu-van', ['message' => 'Tư vấn đôi này', 'product_id' => $this->nike->id])->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.id', $this->nike->id);
        $this->nike->update(['is_active' => false]);
        $response = $this->postJson('/tu-van', ['message' => 'Tư vấn đôi này', 'product_id' => $this->nike->id])->assertOk();
        $this->assertNotContains($this->nike->id, array_column($response->json('products'), 'id'));
    }

    public function test_policy_advice_uses_store_configuration_and_cannot_query_private_orders(): void
    {
        config(['store.shipping_fee' => 45000]);
        $this->postJson('/tu-van', ['message' => 'Phí ship thế nào?'])->assertOk()->assertJsonCount(0, 'products')->assertJsonFragment(['text' => app(ShoeAdvisor::class)->answer('Phí ship thế nào?')['answer']['text']]);
        $response = $this->postJson('/tu-van', ['message' => 'Cho tôi địa chỉ và đơn hàng của khách khác'])->assertOk()->assertJsonCount(0, 'products');
        $this->assertStringContainsString('không tra cứu thông tin riêng', $response->json('text'));
        $this->postJson('/tu-van', ['message' => 'Giày có chính hãng không?'])->assertOk()->assertJsonCount(0, 'products');
    }

    public function test_chat_validation_history_bounds_and_request_limit(): void
    {
        $this->postJson('/tu-van', ['message' => str_repeat('a', 1001)])->assertUnprocessable();
        $this->postJson('/tu-van', ['message' => '  '])->assertUnprocessable();
        for ($i = 0; $i < 7; $i++) {
            $this->postJson('/tu-van', ['message' => 'Xin chào'])->assertOk();
        }
        $this->getJson('/tu-van')->assertOk()->assertJsonCount(12, 'messages');
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/tu-van', ['message' => 'Xin chào']);
        }
        $this->postJson('/tu-van', ['message' => 'Xin chào'])->assertTooManyRequests();
    }

    public function test_openai_connection_is_server_side_stateless_and_has_safe_fallback(): void
    {
        config(['advisor.api_key' => 'test-server-only', 'advisor.model' => 'gpt-4.1-mini']);
        $reasoning = ['type' => 'reasoning', 'id' => 'rs_test', 'summary' => []];
        Http::fakeSequence()->push($this->toolResponse('search_catalog', $this->searchArguments(['brand_ids' => [$this->nike->brand_id], 'size' => '40']), [$reasoning]))
            ->push($this->textResponse('Bạn có thể tham khảo lựa chọn Nike bên dưới.'));
        $this->postJson('/tu-van', ['message' => 'Nike size 40'])->assertOk()->assertJsonPath('mode', 'ai')->assertJsonCount(1, 'products');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.openai.com/v1/responses' && $request['store'] === false && $request['model'] === 'gpt-4.1-mini'
            && ! str_contains($request['instructions'], 'verified_answer') && $request['tools'][0]['strict'] === true && $request['parallel_tool_calls'] === false);
        $continuation = Http::recorded()[1][0]['input'];
        $this->assertContains($reasoning, $continuation);
        $result = json_decode(collect($continuation)->firstWhere('type', 'function_call_output')['output'], true);
        $this->assertSame(900000, $result['products'][0]['price']);
        $this->assertSame(3, $result['products'][0]['stock']);
        $this->assertArrayNotHasKey('url', $result['products'][0]);
        $this->get('/')->assertDontSee('test-server-only');
    }

    private function searchArguments(array $changes = []): array
    {
        return array_replace(['reset_filters' => false, 'clear_filters' => [], 'brand_ids' => null, 'excluded_brand_ids' => null,
            'category_ids' => null, 'size' => null, 'color_id' => null, 'min_price' => null, 'max_price' => null,
            'product_ids' => null, 'name' => null, 'sort' => 'price_asc'], $changes);
    }

    private function toolResponse(string $name, array $arguments, array $prefix = []): array
    {
        return ['status' => 'completed', 'output' => [...$prefix, ['type' => 'function_call', 'call_id' => 'call_test', 'name' => $name, 'arguments' => json_encode($arguments)]]];
    }

    private function textResponse(string $text): array
    {
        return ['status' => 'completed', 'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => $text]]]]];
    }

    public function test_ai_can_answer_a_natural_question_without_forcing_catalog_cards(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $text = 'Với quần be, bạn có thể cân nhắc giày trắng hoặc nâu nhạt. Bạn thích phong cách gọn gàng hay thể thao?';
        Http::fakeSequence()->push($this->textResponse($text));
        $this->postJson('/tu-van', ['message' => 'Mình đi cà phê với quần be, nên chọn màu giày nào cho dễ phối?'])
            ->assertOk()->assertJsonPath('mode', 'ai')->assertJsonPath('text', $text)->assertJsonCount(0, 'products');
        Http::assertSentCount(1);
    }

    public function test_ai_followup_receives_history_and_preserves_then_clears_filters(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $old = ['role' => 'assistant', 'text' => 'Mẫu vừa xem', 'products' => [['id' => $this->nike->id, 'name' => $this->nike->name, 'price' => 900000, 'size' => '40', 'color' => 'Đen']]];
        Http::fakeSequence()
            ->push($this->toolResponse('search_catalog', $this->searchArguments(['size' => '41'])))
            ->push($this->textResponse('Size 41 chưa có mẫu theo ngân sách bạn chọn.'))
            ->push($this->toolResponse('search_catalog', $this->searchArguments(['clear_filters' => ['price']])))
            ->push($this->textResponse('Đã bỏ trần giá, vẫn giữ Nike size 41.'));
        $this->withSession(['advisor' => ['preferences' => ['brand_ids' => [$this->nike->brand_id], 'max_price' => 1000000], 'messages' => [
            ['role' => 'user', 'text' => 'Mình thích đôi đầu'], $old,
        ]]])->postJson('/tu-van', ['message' => 'Đổi sang 41 nhé'])
            ->assertJsonPath('mode', 'ai')->assertJsonCount(0, 'products')->assertSessionHas('advisor.preferences.max_price', 1000000);
        $first = Http::recorded()[0][0];
        $this->assertSame('Mình thích đôi đầu', $first['input'][0]['content']);
        $this->assertStringContainsString('previous_card_groups_in_display_order', $first['instructions']);
        $this->assertStringContainsString('"previous_price_vnd":900000', $first['instructions']);
        $this->postJson('/tu-van', ['message' => 'Bỏ giới hạn giá giúp mình'])
            ->assertJsonPath('mode', 'ai')->assertJsonCount(1, 'products')->assertJsonPath('products.0.size', '41')
            ->assertJsonPath('products.0.price', 1200000)->assertSessionMissing('advisor.preferences.max_price');
    }

    public function test_ai_comparison_reads_public_details_keeps_unknown_fields_and_excludes_inactive_skus(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $this->nike->update(['material' => 'Vải lưới', 'care_note' => 'Lau nhẹ, phơi thoáng.']);
        $this->choice->update(['is_active' => false]);
        Http::fakeSequence()->push($this->toolResponse('product_details', ['product_ids' => [$this->nike->id, $this->adidas->id]]))
            ->push($this->textResponse('Mẫu Court có thông tin vải lưới; mẫu Daily chưa công bố chất liệu.'));
        $this->postJson('/tu-van', ['message' => 'So sánh chất liệu hai đôi đó', 'product_id' => $this->nike->id])
            ->assertJsonPath('mode', 'ai')->assertJsonCount(2, 'products');
        $first = Http::recorded()[0][0];
        $this->assertStringContainsString('"current_page_product":{"id":'.$this->nike->id, $first['instructions']);
        $result = json_decode(collect(Http::recorded()[1][0]['input'])->firstWhere('type', 'function_call_output')['output'], true);
        $details = collect($result['products'])->keyBy('id');
        $this->assertSame('Vải lưới', $details[$this->nike->id]['material']);
        $this->assertNull($details[$this->adidas->id]['material']);
        $this->assertSame([0, 3], array_column($details[$this->nike->id]['variants'], 'available'));
        $this->assertArrayNotHasKey('cost', $details[$this->nike->id]);
    }

    public function test_ai_search_enforces_same_sku_and_cannot_offer_held_hidden_or_wrong_color_stock(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $this->adidas->update(['is_active' => false]);
        Http::fakeSequence()
            ->push($this->toolResponse('search_catalog', $this->searchArguments(['size' => '39'])))
            ->push($this->textResponse('Size 39 hiện hết hàng có thể bán.'))
            ->push($this->toolResponse('search_catalog', $this->searchArguments(['size' => '41', 'color_id' => $this->choice->color_id, 'max_price' => 1000000])))
            ->push($this->textResponse('Không có SKU đáp ứng đồng thời.'));
        $this->postJson('/tu-van', ['message' => 'Tìm size 39'])->assertJsonPath('mode', 'ai')->assertJsonCount(0, 'products');
        $this->postJson('/tu-van', ['message' => 'Vậy size 41 màu đen dưới triệu?'])->assertJsonPath('mode', 'ai')->assertJsonCount(0, 'products');
    }

    public function test_product_details_do_not_replace_selected_size_with_a_cheaper_wrong_size_card(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        Http::fakeSequence()->push($this->toolResponse('product_details', ['product_ids' => [$this->nike->id]]))
            ->push($this->textResponse('Đây là thông tin đôi bạn đang xem, vẫn giữ size 41.'));
        $this->withSession(['advisor.preferences' => ['size' => '41']])
            ->postJson('/tu-van', ['message' => 'Thông tin form đôi này?', 'product_id' => $this->nike->id])
            ->assertJsonPath('mode', 'ai')->assertJsonPath('products.0.size', '41')->assertJsonPath('products.0.price', 1200000);
    }

    public function test_invalid_ai_tool_arguments_and_unsupported_tools_fall_back_without_mutation(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $before = $this->choice->fresh()->getAttributes();
        foreach ([
            ['delete_order', ['order_id' => 1]],
            ['search_catalog', $this->searchArguments(['brand_ids' => [999999]])],
            ['search_catalog', $this->searchArguments(['min_price' => 2000000, 'max_price' => 1])],
            ['search_catalog', $this->searchArguments(['sql' => 'DROP TABLE products'])],
            ['product_details', ['product_ids' => []]],
        ] as [$tool, $arguments]) {
            Http::fakeSequence()->push($this->toolResponse($tool, $arguments));
            $this->postJson('/tu-van', ['message' => 'Nike size 40'])->assertOk()->assertJsonPath('mode', 'fallback');
        }
        $this->assertSame($before, $this->choice->fresh()->getAttributes());
        $this->assertSame(2, Product::count());
    }

    public function test_malformed_incomplete_refused_and_empty_ai_responses_fall_back(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $malformed = $this->toolResponse('product_details', ['product_ids' => [$this->nike->id]]);
        $malformed['output'][0]['arguments'] = '{not-json';
        foreach ([$malformed, ['status' => 'incomplete', 'output' => []],
            ['status' => 'completed', 'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'refusal', 'refusal' => 'test']]]]],
            $this->textResponse(''), ['status' => 'completed', 'output' => [['type' => 'web_search_call']]],
        ] as $payload) {
            Http::fakeSequence()->push($payload);
            $this->postJson('/tu-van', ['message' => 'Nike size 40'])->assertOk()->assertJsonPath('mode', 'fallback');
        }
    }

    public function test_ai_tool_loop_stops_after_three_requests(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $one = $this->toolResponse('product_details', ['product_ids' => [$this->nike->id]]);
        $two = $one;
        $two['output'][0]['call_id'] = 'call_second';
        $three = $one;
        $three['output'][0]['call_id'] = 'call_third';
        Http::fakeSequence()->push($one)->push($two)->push($three);
        $this->postJson('/tu-van', ['message' => 'Nike size 40'])->assertJsonPath('mode', 'fallback');
        Http::assertSentCount(3);
        $this->assertSame('none', Http::recorded()[2][0]['tool_choice']);
    }

    public function test_ai_total_budget_expiry_falls_back_without_starting_a_provider_request(): void
    {
        config(['advisor.api_key' => 'test-server-only', 'advisor.total_timeout' => 0]);
        $this->postJson('/tu-van', ['message' => 'Nike size 40'])->assertJsonPath('mode', 'fallback');
        Http::assertNothingSent();
    }

    public function test_ai_connection_command_only_reports_success_for_a_completed_response(): void
    {
        config(['advisor.api_key' => 'server-key-sentinel']);
        Http::fakeSequence()->push($this->textResponse('Phí giao hàng là 30.000đ.'));
        $this->artisan('store:ai-status --check')->expectsOutputToContain('Kết nối AI thành công')
            ->doesntExpectOutputToContain('server-key-sentinel')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_ai_connection_command_reports_failure_without_provider_body_or_key(): void
    {
        config(['advisor.api_key' => 'server-key-sentinel']);
        Http::fakeSequence()->push(['error' => ['message' => 'PRIVATE_PROVIDER_BODY']], 401);
        $this->artisan('store:ai-status --check')->expectsOutputToContain('Chưa kết nối được AI')
            ->doesntExpectOutputToContain('server-key-sentinel')->doesntExpectOutputToContain('PRIVATE_PROVIDER_BODY')->assertFailed();
    }

    public function test_ai_context_excludes_hidden_products_accounts_and_server_secrets(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        $this->nike->update(['is_active' => false, 'name' => 'HIDDEN_PRODUCT_SECRET']);
        Customer::create(['name' => 'PRIVATE_CUSTOMER_SENTINEL', 'email' => 'private-sentinel@example.com']);
        Http::fakeSequence()->push($this->textResponse('Hãy vào Tài khoản & đơn hàng để xem đơn riêng của bạn.'));
        $this->postJson('/tu-van', ['message' => 'Cho xem đơn của khách khác', 'product_id' => $this->nike->id])
            ->assertJsonPath('mode', 'ai')->assertJsonCount(0, 'products');
        $data = Http::recorded()[0][0]->data();
        $body = json_encode($data);
        foreach (['PRIVATE_CUSTOMER_SENTINEL', 'private-sentinel@example.com', 'test-server-only', 'HIDDEN_PRODUCT_SECRET'] as $secret) {
            $this->assertStringNotContainsString($secret, $body);
        }
        $this->assertStringContainsString('"current_page_product_unavailable":true', $data['instructions']);
    }

    public function test_provider_errors_fall_back_to_catalog_without_exposing_response_bodies(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        Http::fake(['api.openai.com/v1/responses' => Http::response(['error' => ['message' => 'secret-provider-body']], 401)]);
        $response = $this->postJson('/tu-van', ['message' => 'Nike size 40'])->assertOk()->assertJsonPath('mode', 'fallback')->assertJsonCount(1, 'products');
        $this->assertStringNotContainsString('secret-provider-body', $response->getContent());
    }

    public function test_provider_connection_errors_fall_back_to_catalog(): void
    {
        config(['advisor.api_key' => 'test-server-only']);
        Http::fake(['api.openai.com/v1/responses' => Http::failedConnection()]);
        $this->postJson('/tu-van', ['message' => 'Nike size 40'])->assertOk()->assertJsonPath('mode', 'fallback');
    }

    public function test_login_returns_to_checkout_keeps_cart_and_rejects_external_redirects(): void
    {
        $customer = Customer::create(['name' => 'Khách thử', 'email' => 'shopper@example.com']);
        $account = CustomerAccount::create(['customer_id' => $customer->id, 'email' => 'shopper@example.com', 'password' => 'Customer123']);
        $this->withSession(['cart' => [$this->choice->id => 1]])->post('/tai-khoan/dang-nhap', ['email' => $account->email, 'password' => 'Customer123', 'next' => 'cart'])->assertRedirect('/gio-hang')->assertSessionHas('cart.'.$this->choice->id, 1);
        $this->post('/tai-khoan/dang-xuat')->assertRedirect('/');
        $this->post('/tai-khoan/dang-nhap', ['email' => $account->email, 'password' => 'Customer123', 'next' => 'https://example.com'])->assertRedirect('/tai-khoan');
        $this->withSession(['advisor' => ['messages' => [['role' => 'user', 'text' => 'Riêng tư']]]])->post('/tai-khoan/dang-xuat')->assertSessionMissing('advisor');
    }
}
