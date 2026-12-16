@extends('layouts.app')
@section('title', $ticket->title)
{{-- Biến: $ticket (đã load customer, replies.user, rating) --}}
@section('content')
@php
    $statusKeys = array_keys(config('helpdesk.status'));
    $stepIndex = array_search($ticket->status, $statusKeys, true);
    $isClosed = $ticket->status === 'closed';
@endphp
<div class="ticket-hero">
    <a href="{{ url()->previous() }}" class="back-link" aria-label="Quay lại">@include('partial.icon', ['name' => 'arrow-left'])</a>
    <div class="ticket-hero-main">
        <h1>{{ $ticket->title }}</h1>
        <div class="ticket-hero-badges">
            @include('partial.status_badge', ['status' => $ticket->status])
            <span class="badge badge-{{ $ticket->priority }}"><i class="dot"></i>{{ config('helpdesk.priority.' . $ticket->priority) }}</span>
            <span class="track-id">{{ $ticket->track_id }}</span>
        </div>
    </div>
    <div class="show-actions">
        @can('update', $ticket)
            <a href="{{ route('tickets.edit', $ticket) }}" class="btn btn-secondary">@include('partial.icon', ['name' => 'pencil', 'size' => 16]) Sửa</a>
        @endcan
        @can('delete', $ticket)
            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" onsubmit="return confirm('Xóa ticket này?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger-ghost">@include('partial.icon', ['name' => 'trash', 'size' => 16]) Xóa</button>
            </form>
        @endcan
    </div>
</div>

{{-- Banner chờ phản hồi chỉ hiện cho chủ ticket (người đang chờ), xác định bằng quyền sở hữu chứ không bằng tên vai trò. --}}
@if ($isClosed)
    <div class="banner banner-info">
        @include('partial.icon', ['name' => 'info', 'size' => 18])
        <span>@guest Ticket này đã đóng. Bạn chỉ có thể xem nội dung. @else Ticket đã đóng, bạn không thể trả lời thêm. @endguest</span>
    </div>
@elseif ($ticket->status === 'new' && auth()->id() === $ticket->customer_id)
    <div class="banner banner-neutral">
        @include('partial.icon', ['name' => 'clock', 'size' => 18])
        <span>Nhân viên sẽ phản hồi sớm nhất có thể.</span>
    </div>
@endif

<div class="thread">
    {{-- Nội dung ticket (HTML đã được lọc ở server) --}}
    <article class="message message--customer">
        <div class="message-head">
            @include('partial.avatar', ['name' => $ticket->customer->name, 'tone' => ($ticket->customer->id % 4) + 1])
            <div class="message-meta">
                <span class="message-author">{{ $ticket->customer->name }}</span>
                <span class="message-date">{{ $ticket->created_at->format('d/m/Y H:i') }}</span>
            </div>
        </div>
        <div class="rich">{!! $ticket->message !!}</div>
    </article>
    @foreach ($ticket->replies as $reply)
        @php
            // Chỉ chủ ticket hoặc nhân viên mới được phản hồi (TicketPolicy::reply) nên
            // phản hồi của người không phải chủ ticket chính là phản hồi từ phía hỗ trợ.
            $isStaffReply = $reply->user_id !== $ticket->customer_id;
            $variant = auth()->id() === $reply->user_id ? 'message--own' : ($isStaffReply ? 'message--staff' : 'message--customer');
        @endphp
        <article class="message {{ $variant }}">
            <div class="message-head">
                @include('partial.avatar', ['name' => $reply->user->name, 'tone' => ($reply->user->id % 4) + 1])
                <div class="message-meta">
                    <span class="message-author">
                        {{ $reply->user->name }}
                        @if ($isStaffReply) @include('partial.role_chip', ['role' => $reply->user->role]) @endif
                    </span>
                    <span class="message-date">{{ $reply->created_at->format('d/m/Y H:i') }}</span>
                </div>
            </div>
            <div class="rich">{!! $reply->message !!}</div>
        </article>
    @endforeach
</div>

{{-- Chỉ chủ ticket / staff (và ticket chưa đóng) mới được trả lời --}}
@can('reply', $ticket)
    @include('partial.form.reply', ['ticket' => $ticket])
@endcan
{{-- Chỉ customer là chủ ticket (đang giải quyết/đã giải quyết/đóng) mới được đánh giá --}}
@can('rate', $ticket)
    <div class="rating-box">
        @include('partial.form.rating', ['ticket' => $ticket, 'rating' => $ticket->rating])
    </div>
@endcan
@endsection

@section('aside')
<div class="stepper-card">
    <h2 class="info-title">Tiến độ xử lý</h2>
    <ol class="stepper">
        @foreach (config('helpdesk.status') as $key => $label)
            @php
                $i = $loop->index;
                $state = ($i < $stepIndex || $isClosed) ? 'is-done' : ($i === $stepIndex ? 'is-current' : '');
            @endphp
            <li class="step {{ $state }}">
                @unless ($loop->last) <span class="step-track"></span> @endunless
                <span class="step-dot">
                    @if ($state === 'is-done') @include('partial.icon', ['name' => 'check', 'size' => 14])
                    @elseif ($state === 'is-current') <span class="step-core"></span>
                    @endif
                </span>
                <span class="step-label">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
</div>
<div class="info-card">
    <h2 class="info-title">Thông tin Ticket</h2>
    <ul class="info-list">
        <li><span class="info-label">Mã Ticket</span><span class="info-value mono">{{ $ticket->track_id }}</span></li>
        <li><span class="info-label">Trạng thái</span><span class="info-value">@include('partial.status_badge', ['status' => $ticket->status])</span></li>
        <li><span class="info-label">Ngày tạo</span><span class="info-value">{{ $ticket->created_at->format('d/m/Y') }}</span></li>
        <li><span class="info-label">Mức độ ưu tiên</span><span class="info-value"><span class="badge badge-{{ $ticket->priority }}"><i class="dot"></i>{{ config('helpdesk.priority.' . $ticket->priority) }}</span></span></li>
        <li><span class="info-label">Người tạo</span><span class="info-value">@include('partial.avatar', ['name' => $ticket->customer->name, 'size' => 'sm', 'tone' => ($ticket->customer->id % 4) + 1]) {{ $ticket->customer->name }}</span></li>
        <li><span class="info-label">Đánh giá</span><span class="info-value">@include('partial.stars', ['stars' => $ticket->rating->stars ?? 0])</span></li>
    </ul>
</div>
@guest
    <div class="info-card cta-card">
        <h3>Cần hỗ trợ riêng?</h3>
        <p>Đăng nhập để gửi ticket và được nhân viên phản hồi.</p>
        <a href="{{ route('login') }}" class="btn btn-block">Đăng nhập để gửi ticket</a>
    </div>
@endguest
@endsection
