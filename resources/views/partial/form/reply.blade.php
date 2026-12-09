{{-- Trả lời ticket (khung soạn thảo). Tham số: $ticket --}}
<form method="POST" action="{{ route('tickets.reply', $ticket) }}" class="composer">
    @csrf
    <div class="composer-title">Trả lời</div>
    @include('partial.rich_editor', ['name' => 'message', 'value' => '', 'placeholder' => 'Nhập nội dung trả lời...'])
    <div class="composer-actions">
        <button class="btn">@include('partial.icon', ['name' => 'send', 'size' => 18]) Gửi trả lời</button>
    </div>
</form>
