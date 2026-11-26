<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAccountAdminTest extends TestCase
{
    use RefreshDatabase;

    private function customerAccount(): CustomerAccount
    {
        $customer = Customer::create(['name' => 'Khách thử', 'phone' => '0901234567']);

        return CustomerAccount::create(['customer_id' => $customer->id, 'email' => 'buyer@example.test', 'password' => 'OldPass123']);
    }

    public function test_only_admin_can_view_or_modify_customer_accounts(): void
    {
        $account = $this->customerAccount();
        $this->get(route('customer-accounts.index'))->assertRedirect();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $this->actingAs($staff)->get(route('customer-accounts.index'))->assertForbidden();
        $this->actingAs($staff)->patch(route('customer-accounts.status', $account), ['is_active' => 0])->assertForbidden();
        $this->actingAs($staff)->patch(route('customer-accounts.password', $account), ['password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertForbidden();
        $this->assertTrue($account->fresh()->is_active);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get(route('customer-accounts.index', ['q' => 'buyer@example.test']))->assertOk()->assertSee('buyer@example.test');
        $this->actingAs($admin)->get(route('customer-accounts.index', ['edit' => $account->id]))->assertOk()->assertSee('Đặt lại mật khẩu');
        $this->actingAs($admin)->get(route('customer-accounts.index', ['edit' => 'invalid']))->assertSessionHasErrors('edit');
        $this->actingAs($admin)->get(route('customer-accounts.index', ['q' => 'unmatched']))->assertOk()->assertDontSee('buyer@example.test');
    }

    public function test_lock_revokes_existing_session_and_blocks_login_without_deleting_customer(): void
    {
        $account = $this->customerAccount();
        $customerId = $account->customer_id;
        $this->post(route('account.login.submit'), ['email' => $account->email, 'password' => 'OldPass123'])->assertRedirect(route('account.index'));
        $version = $account->auth_version;
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->patch(route('customer-accounts.status', $account), ['is_active' => 0])->assertRedirect();
        $this->assertFalse($account->fresh()->is_active);
        $this->assertSame($version + 1, $account->fresh()->auth_version);
        $this->assertDatabaseHas('customers', ['id' => $customerId]);
        Auth::guard('customer')->forgetUser();
        $this->get(route('account.index'))->assertRedirect(route('account.login'));
        $this->assertGuest('customer');
        $this->post(route('account.login.submit'), ['email' => $account->email, 'password' => 'OldPass123'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->patch(route('customer-accounts.status', $account), ['is_active' => 1])->assertRedirect();
        $this->post(route('account.login.submit'), ['email' => $account->email, 'password' => 'OldPass123'])->assertRedirect(route('account.index'));
    }

    public function test_admin_can_reset_password_with_validation_and_revoke_old_credentials(): void
    {
        $account = $this->customerAccount();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->patch(route('customer-accounts.password', $account), ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $account->forceFill(['remember_token' => 'persistent-session-token'])->save();
        $version = $account->auth_version;
        $this->actingAs($admin)->patch(route('customer-accounts.password', $account), ['password' => 'NewSecure123', 'password_confirmation' => 'NewSecure123'])->assertRedirect();
        $this->assertNull($account->fresh()->remember_token);
        $this->assertTrue(Hash::check('NewSecure123', $account->fresh()->password));
        $this->assertSame($version + 1, $account->fresh()->auth_version);
        $this->assertSame($account->customer_id, $account->fresh()->customer_id);
        $this->post(route('account.login.submit'), ['email' => $account->email, 'password' => 'OldPass123'])->assertSessionHasErrors('email');
        $this->post(route('account.login.submit'), ['email' => $account->email, 'password' => 'NewSecure123'])->assertRedirect(route('account.index'));
    }

    public function test_customer_password_change_revokes_remember_token_and_keeps_current_session(): void
    {
        $account = $this->customerAccount();
        $this->post(route('account.login.submit'), ['email' => $account->email, 'password' => 'OldPass123'])->assertRedirect(route('account.index'));
        $account->forceFill(['remember_token' => 'old-remember-token'])->save();
        Auth::guard('customer')->forgetUser();

        $this->put(route('account.password'), [
            'current_password' => 'OldPass123',
            'password' => 'FreshPass123',
            'password_confirmation' => 'FreshPass123',
        ])->assertRedirect();

        $this->assertNull($account->fresh()->remember_token);
        $this->assertTrue(Hash::check('FreshPass123', $account->fresh()->password));
        $this->get(route('account.index'))->assertOk();
    }
}
