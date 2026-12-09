{{--
  Bảng ticket dùng chung (theo bảng tickets, ratings, users).
  Tham số: $tickets (paginator), $mode ('customer' | 'staff'),
           $sortable (mặc định true; false => không hiện nút sắp xếp, dùng cho danh sách controller không hỗ trợ sắp xếp)
  Cột "Hoạt động": Sửa (chuyển sang trang Edit) và Xóa.
  Danh sách của staff/admin: đổi nhanh Trạng thái ngay trên bảng (partial.inline_select).
--}}
@php
    $staff = ($mode ?? 'customer') === 'staff';
    $plain = isset($sortable) && $sortable === false;
    // Sắp xếp mặc định của từng danh sách (khớp với controller) để tô sáng nút sort
    $sortDefault = $staff ? ['updated_at', 'desc'] : ['created_at', 'desc'];
@endphp
<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                @include('partial.sort_th', ['key' => 'track_id', 'label' => 'Mã Ticket', 'plain' => $plain])
                @include('partial.sort_th', ['key' => 'title', 'label' => 'Tiêu đề', 'plain' => $plain])
                @if ($staff)
                    @include('partial.sort_th', ['key' => 'customer', 'label' => 'Người tạo', 'plain' => $plain])
                @else
                    @include('partial.sort_th', ['key' => 'status', 'label' => 'Trạng thái', 'plain' => $plain])
                @endif
                @include('partial.sort_th', ['key' => 'priority', 'label' => 'Mức độ ưu tiên', 'plain' => $plain])
                @include('partial.sort_th', ['key' => 'created_at', 'label' => 'Ngày tạo', 'plain' => $plain])
                @if ($staff)
                    @include('partial.sort_th', ['key' => 'status', 'label' => 'Trạng thái', 'plain' => $plain])
                    @include('partial.sort_th', ['key' => 'updated_at', 'label' => 'Ngày cập nhật', 'plain' => $plain])
                @endif
                @include('partial.sort_th', ['key' => 'rating', 'label' => 'Rating', 'plain' => $plain])
                <th>Hoạt động</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tickets as $t)
                <tr>
                    <td data-label="Mã Ticket"><span class="mono">{{ $t->track_id }}</span></td>
                    <td data-label="Tiêu đề" class="cell-title"><a href="{{ route('tickets.show', $t) }}">{{ $t->title }}</a></td>
                    @if ($staff)
                        <td data-label="Người tạo">
                            <span class="cell-user">
                                @include('partial.avatar', ['name' => $t->customer->name, 'size' => 'sm', 'tone' => ($t->customer->id % 4) + 1])
                                {{ $t->customer->name }}
                            </span>
                        </td>
                    @else
                        <td data-label="Trạng thái">@include('partial.status_badge', ['status' => $t->status])</td>
                    @endif
                    <td data-label="Mức độ ưu tiên"><span class="badge badge-{{ $t->priority }}"><i class="dot"></i>{{ config('helpdesk.priority.' . $t->priority) }}</span></td>
                    <td data-label="Ngày tạo">{{ $t->created_at->format('d/m/Y') }}</td>
                    @if ($staff)
                        <td data-label="Trạng thái">
                            @can('update', $t)
                                @include('partial.inline_select', [
                                    'action' => route('tickets.update', $t),
                                    'name' => 'status',
                                    'value' => $t->status,
                                    'options' => config('helpdesk.status'),
                                    'label' => 'Trạng thái ' . $t->track_id,
                                    'badge' => true,
                                ])
                            @else
                                @include('partial.status_badge', ['status' => $t->status])
                            @endcan
                        </td>
                        <td data-label="Ngày cập nhật">{{ $t->updated_at->format('d/m/Y') }}</td>
                    @endif
                    <td data-label="Rating">@include('partial.stars', ['stars' => $t->rating->stars ?? 0])</td>
                    <td class="nowrap">
                        @can('update', $t)
                            <a href="{{ route('tickets.edit', $t) }}" class="act-edit">Sửa</a>
                        @endcan
                        @can('delete', $t)
                            <form method="POST" action="{{ route('tickets.destroy', $t) }}" class="inline-form"
                                  onsubmit="return confirm('Xóa ticket này?')">
                                @csrf
                                @method('DELETE')
                                <button class="act-del">Xóa</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="empty">Không có ticket nào.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pager">{{ $tickets->withQueryString()->links('partial.pagination') }}</div>
