{{-- Thẻ ticket (trang chủ, tìm kiếm, "Gần đây"). Tham số: $ticket (có rating, replies_count nếu có) --}}
<a href="{{ route('tickets.show', $ticket) }}" class="ticket-card">
    <div class="ticket-card-top">
        <span class="track-id">{{ $ticket->track_id }}</span>
        @include('partial.status_badge', ['status' => $ticket->status])
    </div>
    <h3>{{ $ticket->title }}</h3>
    <div class="ticket-meta">
        <span class="meta-item">@include('partial.icon', ['name' => 'calendar', 'size' => 14]) {{ $ticket->created_at->format('d/m/Y') }}</span>
        @include('partial.stars', ['stars' => $ticket->rating->stars ?? 0])
        @if (isset($ticket->replies_count))
            <span class="meta-item">@include('partial.icon', ['name' => 'message-square', 'size' => 14]) {{ $ticket->replies_count }} phản hồi</span>
        @endif
    </div>
</a>
