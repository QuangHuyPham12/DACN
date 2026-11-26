<?php

namespace App\Http\Controllers;

use App\Models\CustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CustomerAccountAdminController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:200',
            'status' => ['nullable', Rule::in(['all', 'active', 'locked'])],
            'edit' => 'nullable|integer|min:1',
        ]);
        $query = CustomerAccount::query()->with('customer');
        if ($search = trim($data['q'] ?? '')) {
            $query->where(function ($builder) use ($search) {
                $builder->where('email', 'like', '%'.$search.'%')
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%'));
            });
        }
        if (($data['status'] ?? 'all') !== 'all') {
            $query->where('is_active', $data['status'] === 'active');
        }

        return response()->view('admin.customer-accounts', [
            'pageTitle' => 'Tài khoản khách hàng',
            'pageSubtitle' => 'Quản lý đăng nhập, trạng thái và lịch sử mua của khách.',
            'accounts' => $query->latest('id')->paginate(12)->withQueryString(),
            'selected' => isset($data['edit']) ? CustomerAccount::with('customer')->find($data['edit']) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function status(Request $request, CustomerAccount $account)
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $active = (bool) $data['is_active'];
        DB::transaction(function () use ($account, $active) {
            $locked = CustomerAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_active !== $active) {
                $locked->forceFill(['is_active' => $active, 'auth_version' => $locked->auth_version + 1])->save();
            }
        });

        return back()->with('success', $active ? 'Đã mở khóa tài khoản khách hàng.' : 'Đã khóa tài khoản khách hàng và thu hồi phiên đăng nhập.');
    }

    public function password(Request $request, CustomerAccount $account)
    {
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]);
        DB::transaction(function () use ($account, $data) {
            $locked = CustomerAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill(['password' => $data['password'], 'auth_version' => $locked->auth_version + 1, 'remember_token' => null])->save();
            DB::table('customer_password_reset_tokens')->where('email', $locked->email)->delete();
        });

        return back()->with('success', 'Đã đặt lại mật khẩu và thu hồi các phiên đăng nhập cũ. Hãy thông báo mật khẩu mới qua kênh an toàn.');
    }
}
