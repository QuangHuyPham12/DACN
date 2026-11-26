<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdvisorStatusTest extends TestCase
{
    public function test_status_never_calls_provider_unless_explicitly_requested_and_never_prints_key(): void
    {
        Http::preventStrayRequests();
        config(['advisor.api_key' => null]);
        $this->artisan('store:ai-status')->expectsOutputToContain('Chưa cấu hình OPENAI_API_KEY')->assertSuccessful();
        config(['advisor.api_key' => 'server-key-sentinel']);
        $this->artisan('store:ai-status')->expectsOutputToContain('Đã có khóa')->doesntExpectOutputToContain('server-key-sentinel')->assertSuccessful();
        Http::assertNothingSent();
    }

    public function test_connection_check_without_key_returns_a_useful_failure_without_a_request(): void
    {
        Http::preventStrayRequests();
        config(['advisor.api_key' => null]);
        $this->artisan('store:ai-status --check')->expectsOutputToContain('Chưa cấu hình OPENAI_API_KEY')->assertFailed();
        Http::assertNothingSent();
    }
}
