@extends('layouts.app')
@section('title', 'Tạo Ticket')
@section('content')
<div class="back-head">
    <a href="{{ route('tickets.index') }}" class="back-link" aria-label="Quay lại">@include('partial.icon', ['name' => 'arrow-left'])</a>
    <div>
        <h1 class="page-title">Tạo Ticket</h1>
        <p class="page-sub">Mô tả rõ vấn đề để nhân viên hỗ trợ nhanh hơn.</p>
    </div>
</div>
@include('partial.form.ticket', ['ticket' => null])
@endsection
@section('aside')
<div class="info-card">
    <h2 class="info-title">Mẹo để được hỗ trợ nhanh</h2>
    <ul class="tip-list">
        <li>@include('partial.icon', ['name' => 'check-circle', 'size' => 18]) <span>Nêu rõ thiết bị và trình duyệt</span></li>
        <li>@include('partial.icon', ['name' => 'check-circle', 'size' => 18]) <span>Ghi lại các bước đã thử</span></li>
        <li>@include('partial.icon', ['name' => 'check-circle', 'size' => 18]) <span>Chọn mức ưu tiên đúng với mức độ khẩn cấp</span></li>
    </ul>
</div>
@endsection
