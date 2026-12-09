@extends('layouts.app')
@section('title', 'Danh sách User')
{{-- Biến: $users (paginator) --}}
@section('content')
<div class="page-head">
    <h1 class="page-title">Danh sách User</h1>
</div>
<div class="toolbar">
    @include('partial.search_box', ['action' => route('admin.users.index'), 'placeholder' => 'Tìm theo mã, tên, email hoặc trạng thái'])
    @include('partial.filter_box', [
        'action' => route('admin.users.index'),
        'fields' => [
            ['name' => 'role', 'label' => 'Vai trò', 'options' => config('helpdesk.roles')],
            ['name' => 'status', 'label' => 'Trạng thái', 'options' => config('helpdesk.user_status')],
            ['name' => 'created_from', 'label' => 'Tạo từ ngày', 'type' => 'date'],
            ['name' => 'created_to', 'label' => 'Đến ngày', 'type' => 'date'],
        ],
    ])
</div>
<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                @php $sortDefault = ['id', 'asc']; @endphp
                @include('partial.sort_th', ['key' => 'id', 'label' => 'Mã User'])
                @include('partial.sort_th', ['key' => 'name', 'label' => 'Tên'])
                @include('partial.sort_th', ['key' => 'email', 'label' => 'Email'])
                @include('partial.sort_th', ['key' => 'role', 'label' => 'Vai trò'])
                @include('partial.sort_th', ['key' => 'status', 'label' => 'Trạng thái'])
                @include('partial.sort_th', ['key' => 'created_at', 'label' => 'Ngày tạo'])
                <th>Hoạt động</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $u)
                <tr>
                    <td data-label="Mã User"><span class="mono">{{ $u->id }}</span></td>
                    <td data-label="Tên">
                        <a href="{{ route('admin.users.edit', $u) }}" class="cell-user">
                            @include('partial.avatar', ['name' => $u->name, 'size' => 'sm', 'tone' => ($u->id % 4) + 1])
                            {{ $u->name }}
                        </a>
                    </td>
                    <td data-label="Email">{{ $u->email }}</td>
                    {{-- Đổi nhanh vai trò / trạng thái ngay trên danh sách; không tự đổi được chính mình --}}
                    @if ($u->id === auth()->id())
                        <td data-label="Vai trò">@include('partial.role_chip', ['role' => $u->role])</td>
                        <td data-label="Trạng thái"><span class="chip {{ $u->is_blocked ? 'chip-danger' : 'chip-success' }}" title="Bạn không thể thay đổi chính mình">{{ config('helpdesk.user_status.' . (int) $u->is_blocked) }}</span></td>
                    @else
                        <td data-label="Vai trò">
                            @include('partial.inline_select', [
                                'action' => route('admin.users.update', $u),
                                'name' => 'role',
                                'value' => $u->role,
                                'options' => config('helpdesk.roles'),
                                'label' => 'Vai trò của ' . $u->name,
                            ])
                        </td>
                        <td data-label="Trạng thái">
                            @include('partial.inline_select', [
                                'action' => route('admin.users.update', $u),
                                'name' => 'is_blocked',
                                'value' => (int) $u->is_blocked,
                                'options' => config('helpdesk.user_status'),
                                'label' => 'Trạng thái của ' . $u->name,
                                'tone' => $u->is_blocked ? 'danger' : 'success',
                            ])
                        </td>
                    @endif
                    <td data-label="Ngày tạo">{{ $u->created_at->format('d/m/Y') }}</td>
                    <td class="nowrap">
                        <a href="{{ route('admin.users.edit', $u) }}" class="act-edit">Sửa</a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline-form"
                                  onsubmit="return confirm('Xóa tài khoản này?')">
                                @csrf
                                @method('DELETE')
                                <button class="act-del">Xóa</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Không có user nào.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pager">{{ $users->withQueryString()->links('partial.pagination') }}</div>
@endsection
