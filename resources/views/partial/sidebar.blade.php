@php
    $me = auth()->user();

    // Menu dựng theo QUYỀN (config/rbac.php), không theo tên vai trò: gán thêm quyền cho vai trò nào thì menu tự hiện.
    // Mỗi mục: [nhãn, route, mẫu route để tô sáng, icon]
    $menu = [];

    if ($me->can('tickets.view_own')) {
        $menu[] = ['Dashboard', 'dashboard', ['dashboard'], 'layout-dashboard'];
    }
    if ($me->can('tickets.view_any')) {
        $menu[] = ['Danh sách Ticket', 'staff.tickets.index', ['staff.tickets.*', 'tickets.show', 'tickets.edit'], 'ticket'];
    } elseif ($me->can('tickets.view_own')) {
        $menu[] = ['Danh sách Ticket', 'tickets.index', ['tickets.index', 'tickets.show'], 'ticket'];
    }
    if ($me->can('tickets.create')) {
        $menu[] = ['Tạo Ticket', 'tickets.create', ['tickets.create'], 'plus'];
    }
    if ($me->can('users.manage')) {
        $menu[] = ['Danh sách User', 'admin.users.index', ['admin.users.*'], 'users'];
    }
    if ($me->can('stats.view')) {
        $menu[] = ['Thống kê', 'staff.stats', ['staff.stats'], 'bar-chart'];
    }
    if ($me->can('activities.manage')) {
        $menu[] = ['Lịch sử hoạt động', 'admin.activities.index', ['admin.activities.*'], 'history'];
    }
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
