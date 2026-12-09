<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Guidance')</title>
    @include('partial.assets')
</head>
<body class="guest-body">
    {{-- Trang đăng nhập / đăng ký: chia đôi, trái là khối thương hiệu, phải là thẻ form --}}
    <div class="auth-split">
        <aside class="auth-brand">
            <a href="{{ url('/') }}" class="logo">Guidance</a>
            <div class="auth-brand-body">
                <h2>Hỗ trợ nhanh, minh bạch, có lịch sử rõ ràng</h2>
                <ul class="auth-benefits">
                    <li>@include('partial.icon', ['name' => 'check-circle']) Theo dõi ticket theo mã duy nhất</li>
                    <li>@include('partial.icon', ['name' => 'check-circle']) Nhận thông báo khi nhân viên phản hồi</li>
                    <li>@include('partial.icon', ['name' => 'check-circle']) Đánh giá để chúng tôi phục vụ tốt hơn</li>
                </ul>
            </div>
            <p class="auth-brand-foot">Guidance Helpdesk</p>
        </aside>
        <main class="auth-panel">
            <div class="auth-card">
                @include('partial.alert')
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
