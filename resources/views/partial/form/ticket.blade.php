{{--
  Dùng chung cho Tạo Ticket và Sửa Ticket.
  Tham số: $ticket (null khi tạo mới)
  Khi sửa: người có quyền 'tickets.update' (staff, admin) đổi được mức độ ưu tiên và trạng thái;
  tiêu đề / nội dung chỉ người có quyền 'tickets.update_content' (admin) được sửa.
  Giao diện chỉ ẩn/hiện theo Policy; server (TicketPolicy, UpdateTicketRequest) mới là nơi quyết định.
--}}
@php
    $editing = !empty($ticket);
    $canChangeStatus = $editing && auth()->user()->can('update', $ticket);
    $canEditContent = ! $editing || auth()->user()->can('updateContent', $ticket);
    $curPriority = old('priority', $ticket->priority ?? 'medium');
@endphp
<form method="POST" action="{{ $editing ? route('tickets.update', $ticket) : route('tickets.store') }}" class="form-card form-stack">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="field @error('title') has-error @enderror">
        <label for="title" class="field-label">Tiêu đề</label>
        @if ($canEditContent)
            <input id="title" name="title" class="input" required maxlength="255"
                   placeholder="Mô tả ngắn gọn vấn đề của bạn" value="{{ old('title', $ticket->title ?? '') }}">
        @else
            <input id="title" class="input" value="{{ $ticket->title }}" readonly>
            <p class="field-help">Chỉ quản trị viên được sửa tiêu đề và nội dung.</p>
        @endif
        @error('title') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="form-row-2">
        <div class="field @error('priority') has-error @enderror">
            <span class="field-label">Mức độ ưu tiên</span>
            <div class="segmented" role="radiogroup" aria-label="Mức độ ưu tiên">
                @foreach (config('helpdesk.priority') as $key => $label)
                    <label>
                        <input type="radio" name="priority" value="{{ $key }}" @checked($curPriority === $key) required>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('priority') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        @if ($canChangeStatus)
            <div class="field @error('status') has-error @enderror">
                <label for="status" class="field-label">Trạng thái</label>
                <select id="status" name="status" class="input">
                    @foreach (config('helpdesk.status') as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $ticket->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @endif
    </div>
    <div class="field @error('message') has-error @enderror">
        <span class="field-label">Nội dung</span>
        @if ($canEditContent)
            @include('partial.rich_editor', ['name' => 'message', 'value' => $ticket->message ?? '', 'placeholder' => 'Bạn đã thử những gì? Lỗi xuất hiện khi nào?'])
        @else
            <div class="message rich">{!! $ticket->message !!}</div>
        @endif
        @error('message') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="btn-row">
        <button class="btn btn-lg">@include('partial.icon', ['name' => $editing ? 'check' : 'send', 'size' => 18]) {{ $editing ? 'Cập nhật' : 'Gửi Ticket' }}</button>
        <a href="{{ $editing ? route('tickets.show', $ticket) : route('tickets.index') }}" class="btn btn-secondary btn-lg">Hủy</a>
    </div>
</form>
