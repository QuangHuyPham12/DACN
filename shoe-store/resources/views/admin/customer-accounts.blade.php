@extends('layouts.admin')
@section('content')
<div class="split customer-account-admin">
    <section class="card">
        <div class="card-head"><h2 id="customer-account-list-title">Tài khoản khách hàng</h2></div>
        <div class="card-body">
            <search>
                <form method="GET" action="{{ route('customer-accounts.index') }}" aria-labelledby="customer-account-list-title" class="form-grid">
                    <div class="field"><label for="customer-account-search">Tên, email hoặc số điện thoại</label><input id="customer-account-search" name="q" type="search" value="{{ request('q') }}" maxlength="200"></div>
                    <div class="field"><label for="customer-account-filter">Trạng thái</label><select id="customer-account-filter" name="status"><option value="all">Tất cả</option><option value="active" @selected(request('status') === 'active')>Hoạt động</option><option value="locked" @selected(request('status') === 'locked')>Đã khóa</option></select></div>
                    <button id="customer-account-search-submit" class="btn" type="submit">Tìm kiếm</button>
                </form>
            </search>
        </div>
        <div class="table-wrap" tabindex="0" role="region" aria-labelledby="customer-account-list-title">
            <table><caption>Danh sách tài khoản đăng nhập khách hàng</caption><thead><tr><th scope="col">Khách hàng</th><th scope="col">Email đăng nhập</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead><tbody>
            @forelse($accounts as $account)
                <tr><th scope="row"><strong>{{ $account->customer->name }}</strong><small style="display:block">{{ $account->customer->phone }}</small></th><td>{{ $account->email }}</td><td><span class="badge {{ $account->is_active ? 'active' : 'inactive' }}">{{ $account->is_active ? 'Hoạt động' : 'Đã khóa' }}</span></td><td><a class="text-link" href="{{ route('customer-accounts.index', array_merge(request()->only('q','status'), ['edit' => $account->id])) }}">Quản lý {{ $account->customer->name }}</a></td></tr>
            @empty
                <tr><td colspan="4">Không tìm thấy tài khoản nào. <a class="text-link" href="{{ route('customer-accounts.index') }}">Xóa bộ lọc</a></td></tr>
            @endforelse
            </tbody></table>
        </div>
        <div class="card-body">{{ $accounts->links('vendor.pagination.store') }}</div>
    </section>
    <section class="card">
        <div class="card-head"><h2>Quản lý đăng nhập</h2></div>
        <div class="card-body">
            @if($selected)
                <p><strong>{{ $selected->customer->name }}</strong> · {{ $selected->email }}</p>
                <p><a class="text-link" href="{{ route('customers.show', $selected->customer_id) }}">Xem thông tin và lịch sử mua</a></p>
                <form method="POST" action="{{ route('customer-accounts.status', $selected) }}" aria-label="Đổi trạng thái tài khoản {{ $selected->email }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $selected->is_active ? '0' : '1' }}">
                    <p>{{ $selected->is_active ? 'Khóa sẽ chặn đăng nhập và thu hồi phiên hiện tại.' : 'Mở khóa cho phép khách đăng nhập lại.' }}</p>
                    <button id="customer-account-status-submit" class="btn" type="submit">{{ $selected->is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}</button>
                </form>
                <hr>
                <form method="POST" action="{{ route('customer-accounts.password', $selected) }}" aria-labelledby="customer-account-password-title">
                    @csrf @method('PATCH')
                    <h3 id="customer-account-password-title">Đặt lại mật khẩu</h3>
                    <p>Ít nhất 8 ký tự, gồm chữ và số. Phiên đăng nhập cũ sẽ bị thu hồi.</p>
                    <div class="field"><label for="customer-account-password">Mật khẩu mới</label><input id="customer-account-password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
                    <div class="field"><label for="customer-account-password-confirmation">Xác nhận mật khẩu</label><input id="customer-account-password-confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></div>
                    <button id="customer-account-password-submit" class="btn" type="submit">Lưu mật khẩu mới</button>
                </form>
            @else
                <p>Chọn một tài khoản ở danh sách để quản lý. Dữ liệu khách hàng và đơn hàng không bị xóa khi khóa tài khoản.</p>
            @endif
        </div>
    </section>
</div>
@endsection