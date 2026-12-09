<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Guidance')</title>
    @include('partial.assets')
    @stack('styles')
</head>
<body class="{{ auth()->check() ? 'is-auth' : 'is-guest' }}">
    @include('partial.header')
    {{-- Khối hero (chỉ trang chủ dùng) nằm ngoài .page để tràn hết chiều ngang --}}
    @yield('hero')
    <div class="page @hasSection('aside') has-aside @endif">
        @auth
            @include('partial.sidebar')
        @endauth
        <main class="main">
            <div class="container">
                @include('partial.alert')
                @yield('content')
            </div>
        </main>
        @hasSection('aside')
            <aside class="aside">
                @yield('aside')
            </aside>
        @endif
    </div>
    @include('partial.footer')
    @auth
        {{-- Nền mờ khi mở ngăn kéo menu trên màn hình nhỏ --}}
        <div class="sidebar-backdrop" onclick="document.body.classList.remove('sidebar-open')"></div>
    @endauth
    <script>
        // Bấm ra ngoài thì đóng các menu thả (thẻ <details class="dropdown">)
        document.addEventListener('click', function (e) {
            document.querySelectorAll('details.dropdown[open]').forEach(function (d) {
                if (!d.contains(e.target)) d.open = false;
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
