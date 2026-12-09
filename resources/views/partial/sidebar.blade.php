@php
    $me = auth()->user();
    // [nhãn, route, mẫu route để tô sáng, icon]
    $menu = match ($me->role) {
        'admin' => [
            ['Danh sách Ticket', 'staff.tickets.index', ['staff.tickets.*', 'tickets.show', 'tickets.edit'], 'ticket'],
            ['Danh sách User', 'admin.users.index', ['admin.users.*'], 'users'],
            ['Thống kê', 'staff.stats', ['staff.stats'], 'bar-chart'],
            ['Lịch sử hoạt động', 'admin.activities.index', ['admin.activities.*'], 'history'],
        ],
        'staff' => [
            ['Danh sách Ticket', 'staff.tickets.index', ['staff.tickets.*', 'tickets.show', 'tickets.edit'], 'ticket'],
            ['Thống kê', 'staff.stats', ['staff.stats'], 'bar-chart'],
        ],
        default => [
            ['Dashboard', 'dashboard', ['dashboard'], 'layout-dashboard'],
            ['Danh sách Ticket', 'tickets.index', ['tickets.index', 'tickets.show'], 'ticket'],
            ['Tạo Ticket', 'tickets.create', ['tickets.create'], 'plus'],
        ],
    };
@endphp
<nav class="sidebar" aria-label="Menu chính">
    <div class="sidebar-label">Menu</div>
    @foreach ($menu as [$label, $route, $patterns, $icon])
        <a href="{{ route($route) }}" class="nav-item {{ request()->routeIs(...$patterns) ? 'active' : '' }}">
            @include('partial.icon', ['name' => $icon])
            <span>{{ $label }}</span>
        </a>
    @endforeach
    <div class="sidebar-user">
        @include('partial.avatar', ['name' => $me->name, 'tone' => ($me->id % 4) + 1])
        <div class="sidebar-user-info">
            <strong>{{ $me->name }}</strong>
            @include('partial.role_chip', ['role' => $me->role])
        </div>
    </div>
</nav>
