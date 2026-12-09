@extends('layouts.app')
@section('title', 'Tài khoản')
@section('content')
<div class="page-head">
    <h1 class="page-title">Tài khoản</h1>
</div>
<div class="two-col">
    <section class="panel">
        <h2 class="title-sm mb-5">Thông tin</h2>
        @include('partial.form.user', ['user' => auth()->user(), 'action' => route('account.update'), 'admin' => false])
    </section>
    <section class="panel">
        <h2 class="title-sm mb-5">Mật khẩu</h2>
        @include('partial.form.password')
    </section>
</div>
@endsection
