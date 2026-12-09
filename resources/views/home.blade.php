@extends('layouts.app')
@section('title', 'Guidance')
{{-- Trang chủ cho người dùng chưa đăng nhập. Biến: $tickets (paginator, có rating, replies_count) --}}
@section('hero')
<section class="hero">
    <div class="hero-inner">
        <div class="eyebrow">Trung tâm hỗ trợ</div>
        <h1>Tìm lời giải cho vấn đề của bạn</h1>
        <p class="hero-lead">Duyệt các ticket đã được giải quyết và đóng. Có thể câu trả lời bạn cần đã có sẵn.</p>
        @include('partial.search_box', ['action' => route('search'), 'variant' => 'hero', 'placeholder' => 'Tìm giải pháp theo tiêu đề...'])
        <p class="hero-note">Chưa tìm thấy? <a href="{{ route('register') }}">Đăng ký</a> để gửi ticket mới.</p>
    </div>
</section>
@endsection
@section('content')
<div class="section-head">
    <h2 class="section-title">Ticket đã giải quyết gần đây</h2>
</div>
<div class="card-list">
    @forelse ($tickets as $ticket)
        @include('partial.ticket_card', ['ticket' => $ticket])
    @empty
        <div class="empty-state">
            <span class="empty-state-icon">@include('partial.icon', ['name' => 'inbox', 'size' => 28])</span>
            <h3>Chưa có ticket nào được đóng</h3>
            <p>Khi nhân viên giải quyết và đóng ticket, câu trả lời sẽ xuất hiện ở đây.</p>
        </div>
    @endforelse
</div>
<div class="pager">{{ $tickets->links('partial.pagination') }}</div>
@endsection
