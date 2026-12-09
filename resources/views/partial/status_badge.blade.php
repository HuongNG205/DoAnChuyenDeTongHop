{{-- Tham số: $status (new | in_progress | solved | closed) --}}
<span class="badge badge-{{ $status }}"><i class="dot"></i>{{ config('helpdesk.status.' . $status) }}</span>
