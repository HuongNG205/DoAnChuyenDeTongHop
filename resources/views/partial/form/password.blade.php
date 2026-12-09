<form method="POST" action="{{ route('account.password') }}" class="form-stack">
    @csrf
    @method('PUT')
    <div class="field @error('current_password') has-error @enderror">
        <label for="current_password" class="field-label">Nhập mật khẩu cũ</label>
        <input id="current_password" type="password" name="current_password" class="input" required>
        @error('current_password') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="field @error('password') has-error @enderror">
        <label for="password" class="field-label">Nhập mật khẩu mới</label>
        <input id="password" type="password" name="password" class="input" required>
        <p class="field-help">Tối thiểu 6 ký tự.</p>
        @error('password') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="field">
        <label for="password_confirmation" class="field-label">Nhập lại mật khẩu mới</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="input" required>
    </div>
    <div class="btn-row">
        <button class="btn">Xác nhận</button>
    </div>
</form>
