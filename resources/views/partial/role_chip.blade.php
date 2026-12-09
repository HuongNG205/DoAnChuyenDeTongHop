{{-- Nhãn vai trò. Tham số: $role (admin | staff | customer) --}}
<span class="chip chip-{{ $role }}">{{ config('helpdesk.roles.' . $role, $role) }}</span>
