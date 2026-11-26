@extends('layouts.shop')

@section('title', ($register ? 'Tạo tài khoản' : 'Đăng nhập').' · SOLE')

@section('content')
<div class="customer-auth">
    <div class="customer-auth-art">
        <span class="eyebrow">YOUR SOLE SPACE</span>
        <h1>Một tài khoản.<br>Nhiều hành trình.</h1>
        <p>Lưu những đôi giày bạn thích, theo dõi đơn hàng và sẵn sàng cho bước đi tiếp theo.</p>
        <img src="{{ asset('assets/shoe-3.svg') }}" alt="Minh họa sneaker phối cam">
        <span class="auth-art-caption">FIND YOUR PAIR. MAKE YOUR MOVE.</span>
    </div>
    <section class="customer-auth-form">
        <span class="eyebrow">CHÀO BẠN ĐẾN VỚI SOLE</span>
        <h2>{{ $register ? 'Tạo không gian của bạn.' : 'Rất vui được gặp lại bạn.' }}</h2>
        <p>{{ $register ? 'Bắt đầu với một vài thông tin đơn giản.' : 'Đăng nhập tài khoản khách hàng để theo dõi đơn hàng và sản phẩm yêu thích.' }}</p>
        <nav class="auth-tabs" aria-label="Đăng nhập hoặc đăng ký">
            <a class="{{ ! $register ? 'active' : '' }}" href="{{ route('account.login', ['next' => $next]) }}">Đăng nhập</a>
            <a class="{{ $register ? 'active' : '' }}" href="{{ route('account.register', ['next' => $next]) }}">Đăng ký</a>
        </nav>
        <form method="post" action="{{ route($register ? 'account.register.submit' : 'account.login.submit') }}">
            @csrf
            <input type="hidden" name="next" value="{{ $next }}">
            @if ($register)
                <div class="field"><label for="name">Họ và tên</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="name"></div>
                <div class="field"><label for="phone">Số điện thoại</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel"></div>
            @endif
            <div class="field"><label for="email">Địa chỉ email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></div>
            <div class="field">
                <label for="password">Mật khẩu</label>
                <div class="password-field"><input id="password" name="password" type="password" required @if ($register) minlength="8" autocomplete="new-password" @else autocomplete="current-password" @endif><button type="button" data-toggle-password="password" aria-label="Hiện mật khẩu">Hiện</button></div>
                @if ($register)<small>Tối thiểu 8 ký tự, có chữ và số.</small>@endif
            </div>
            @if ($register)<div class="field"><label for="password_confirmation">Nhập lại mật khẩu</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div>@endif
            <button class="btn full-width">{{ $register ? 'Tạo tài khoản' : 'Đăng nhập' }} <x-icon name="arrow"/></button>
        </form>
        @if (! $register)
            <p class="spaced"><a class="text-link" href="{{ route('account.password.request') }}">Quên mật khẩu?</a></p>
            <p class="auth-benefits"><span>✓ Theo dõi đơn hàng và sản phẩm yêu thích</span><span>Nhân viên hoặc quản trị viên? <a class="text-link" href="{{ route('login') }}">Đăng nhập khu vực quản lý</a></span></p>
        @endif
        <p class="auth-switch">{{ $register ? 'Đã có tài khoản?' : 'Lần đầu ghé SOLE?' }} <a href="{{ route($register ? 'account.login' : 'account.register', ['next' => $next]) }}">{{ $register ? 'Đăng nhập' : 'Tạo tài khoản' }}</a></p>
        <a class="back-link" href="{{ route('shop.index') }}">← Tiếp tục mua sắm</a>
    </section>
</div>
@endsection
