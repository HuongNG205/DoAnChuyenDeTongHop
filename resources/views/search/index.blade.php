@extends('layouts.app')
@section('title', 'Tìm kiếm')
{{-- Biến: $tickets (paginator, có rating, replies_count) --}}
@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Kết quả tìm kiếm</h1>
        @if (is_string(request('q')) && request('q') !== '')
            <p class="page-sub">Cho “{{ request('q') }}” · {{ $tickets->total() }} ticket</p>
        @endif
    </div>
</div>
<div class="card-list">
    @forelse ($tickets as $ticket)
        @include('partial.ticket_card', ['ticket' => $ticket])
    @empty
        <div class="empty-state">
            <span class="empty-state-icon">@include('partial.icon', ['name' => 'search', 'size' => 28])</span>
            <h3>Không tìm thấy kết quả.</h3>
            <p>Hãy thử từ khóa khác hoặc đăng ký để gửi ticket mới.</p>
            @guest
                <a href="{{ route('register') }}" class="btn">Đăng ký</a>
            @endguest
        </div>
    @endforelse
</div>
<div class="pager">{{ $tickets->withQueryString()->links('partial.pagination') }}</div>
@endsection
