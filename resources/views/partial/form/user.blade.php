{{--
  Dùng chung cho Quản lý tài khoản (customer) và Chi tiết User (admin).
  Tham số: $user, $action, $admin (bool)
--}}
@php
    $admin = $admin ?? false;
    // Admin không tự đổi vai trò / chặn / xóa chính mình (UpdateUserRequest và UserController cũng chặn ở server).
    $isSelf = $admin && auth()->id() === $user->id;
    $blockedNow = (int) old('is_blocked', $user->is_blocked) === 1;
@endphp
<form method="POST" action="{{ $action }}" class="form-stack">
    @csrf
    @method('PUT')
    @if ($admin)
        <div class="field">
            <label class="field-label">Mã tài khoản</label>
            <input class="input" value="{{ $user->id }}" readonly>
        </div>
    @else
        <div class="field">
            <label class="field-label">Email</label>
            <input class="input" value="{{ $user->email }}" readonly>
        </div>
    @endif
    <div class="field @error('name') has-error @enderror">
        <label for="name" class="field-label">Tên tài khoản</label>
        <input id="name" name="name" class="input" required value="{{ old('name', $user->name) }}">
        @error('name') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    @if ($admin)
        <div class="field @error('email') has-error @enderror">
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" name="email" class="input" required value="{{ old('email', $user->email) }}">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-row-2">
            <div class="field @error('role') has-error @enderror">
                <label for="role" class="field-label">Vai trò</label>
                <select id="role" name="role" class="input" @disabled($isSelf)>
                    @foreach (config('helpdesk.roles') as $key => $label)
                        <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('role') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="field @error('is_blocked') has-error @enderror">
                <label for="is_blocked" class="field-label">Trạng thái</label>
                <select id="is_blocked" name="is_blocked" class="input" @disabled($isSelf)>
                    @foreach (config('helpdesk.user_status') as $key => $label)
                        <option value="{{ $key }}" @selected((int) old('is_blocked', $user->is_blocked) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('is_blocked') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        {{-- Ô "Lý do chặn" chỉ hiện khi trạng thái là Đã chặn (JS bên dưới) --}}
        <div class="field @error('blocked_reason') has-error @enderror" id="blocked-reason-field" @if (! $blockedNow) hidden @endif>
            <label for="blocked_reason" class="field-label">Lý do chặn</label>
            <input id="blocked_reason" name="blocked_reason" class="input" maxlength="255" @disabled($isSelf)
                   placeholder="Chỉ áp dụng khi trạng thái là Đã chặn"
                   value="{{ old('blocked_reason', $user->blocked_reason) }}">
            @error('blocked_reason') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    @endif
    <div class="btn-row">
        <button class="btn">Xác nhận</button>
        @if ($admin && ! $isSelf)
            <button type="submit" form="delete-user" class="btn btn-danger-ghost">Xóa tài khoản</button>
        @endif
    </div>
</form>
@if ($admin && ! $isSelf)
    <form id="delete-user" method="POST" action="{{ route('admin.users.destroy', $user) }}"
          onsubmit="return confirm('Xóa tài khoản này?')">
        @csrf
        @method('DELETE')
    </form>
@endif
@if ($admin)
    <script>
        (function () {
            var select = document.getElementById('is_blocked');
            var field = document.getElementById('blocked-reason-field');
            if (!select || !field) return;
            function toggle() { field.hidden = select.value !== '1'; }
            select.addEventListener('change', toggle);
            toggle();
        })();
    </script>
@endif
