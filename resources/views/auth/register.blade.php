@extends('layouts.guest')
@section('title', 'Đăng ký')
@section('content')
<h1 class="auth-title">Đăng ký</h1>
<p class="auth-sub">Tạo tài khoản để gửi và theo dõi ticket.</p>
<form method="POST" action="{{ route('register') }}" class="auth-form">
    @csrf
    <div class="field">
        <label for="name" class="field-label">Tên người dùng</label>
        <input id="name" name="name" value="{{ old('name') }}" placeholder="Nguyễn Văn A" class="input" required autofocus>
    </div>
    <div class="field">
        <label for="email" class="field-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="ban@email.com" class="input" required>
    </div>
    <div class="field">
        <label for="password" class="field-label">Mật khẩu</label>
        <div class="input-group">
            <input id="password" type="password" name="password" placeholder="Nhập mật khẩu" class="input" required>
            <button type="button" class="input-eye" aria-label="Hiện/ẩn mật khẩu"
                    onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password'">@include('partial.icon', ['name' => 'eye', 'size' => 18])</button>
        </div>
        <p class="field-help">Tối thiểu 6 ký tự.</p>
    </div>
    <button class="btn btn-lg btn-block">Đăng ký</button>
</form>
<div class="auth-foot">
    Đã có tài khoản? <a href="{{ route('login') }}" class="auth-link">Đăng nhập</a>
</div>
@endsection
