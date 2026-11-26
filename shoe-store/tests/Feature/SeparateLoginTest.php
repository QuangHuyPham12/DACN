<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeparateLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_identical_credentials_use_only_the_selected_guard(): void
    {
        $email = 'shared@example.test';
        $password = 'SharedPass123';
        $staff = User::factory()->create(['email' => $email, 'password' => $password, 'is_active' => true, 'role' => 'staff']);
        $customer = Customer::create(['name' => 'Khách hàng', 'phone' => '0901234567']);
        $account = CustomerAccount::create(['customer_id' => $customer->id, 'email' => $email, 'password' => $password]);

        $this->post(route('account.login.submit'), ['email' => $email, 'password' => $password])->assertRedirect(route('account.index'));
        $this->assertAuthenticatedAs($account, 'customer');
        $this->assertGuest('web');
        $this->post(route('account.logout'))->assertRedirect();

        $this->post(route('login.submit'), ['email' => $email, 'password' => $password])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff, 'web');
        $this->assertGuest('customer');
    }

    public function test_customer_credentials_cannot_sign_in_as_staff(): void
    {
        $customer = Customer::create(['name' => 'Khách hàng', 'phone' => '0901234567']);
        CustomerAccount::create(['customer_id' => $customer->id, 'email' => 'customer@example.test', 'password' => 'Customer123']);
        $this->post(route('login.submit'), ['email' => 'customer@example.test', 'password' => 'Customer123'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }
}
