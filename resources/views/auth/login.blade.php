@extends('layouts.guest')
@section('title', 'Đăng nhập')
@section('content')
<h1 class="auth-title">Đăng nhập</h1>
<p class="auth-sub">Chào mừng bạn quay lại Guidance.</p>
<form method="POST" action="{{ route('login') }}" class="auth-form">
    @csrf
    <div class="field">
        <label for="email" class="field-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="ban@email.com" class="input" required autofocus>
    </div>
    <div class="field">
        <label for="password" class="field-label">Mật khẩu</label>
        <div class="input-group">
            <input id="password" type="password" name="password" placeholder="Nhập mật khẩu" class="input" required>
            <button type="button" class="input-eye" aria-label="Hiện/ẩn mật khẩu"
                    onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password'">@include('partial.icon', ['name' => 'eye', 'size' => 18])</button>
        </div>
    </div>
    <button class="btn btn-lg btn-block">Đăng nhập</button>
</form>
<div class="auth-foot">
    Chưa có tài khoản? <a href="{{ route('register') }}" class="auth-link">Đăng ký</a>
</div>
@endsection
