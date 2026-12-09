@extends('layouts.app')
@section('title', 'Dashboard')
{{-- Biến: $total, $solved, $inProgress, $waiting, $closed, $recent (gợi ý: ticket đã đóng có đánh giá từ 3 sao trở lên) --}}
@section('content')
@php
    $pct = fn ($v) => $total > 0 ? round($v / $total * 100, 2) : 0;
    $cards = [
        ['Tổng số Ticket', $total, 'ticket', ''],
        ['Đã giải quyết', $solved + $closed, 'check-circle', 'stat-icon-success'],
        ['Đang giải quyết', $inProgress, 'activity', 'stat-icon-warning'],
        ['Chờ giải quyết', $waiting, 'clock', 'stat-icon-info'],
    ];
@endphp
<div class="page-head">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-sub">Xin chào, {{ auth()->user()->name }}</p>
    </div>
    <a href="{{ route('tickets.create') }}" class="btn btn-accent btn-lg">@include('partial.icon', ['name' => 'plus', 'size' => 18]) Tạo Ticket mới</a>
</div>
<div class="stat-grid">
    @foreach ($cards as [$label, $value, $icon, $tone])
        <div class="stat-card">
            <span class="stat-icon {{ $tone }}">@include('partial.icon', ['name' => $icon, 'size' => 24])</span>
            <div>
                <div class="stat-label">{{ $label }}</div>
                <div class="stat-value">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>
<div class="panel">
    <h2 class="chart-title">Tình trạng ticket của bạn</h2>
    <p class="chart-description">Tỷ lệ ticket theo trạng thái xử lý.</p>
    <div class="progress" role="img" aria-label="Tỷ lệ ticket theo trạng thái">
        <span class="progress-seg seg-new" style="width: {{ $pct($waiting) }}%"></span>
        <span class="progress-seg seg-in_progress" style="width: {{ $pct($inProgress) }}%"></span>
        <span class="progress-seg seg-solved" style="width: {{ $pct($solved) }}%"></span>
        <span class="progress-seg seg-closed" style="width: {{ $pct($closed) }}%"></span>
    </div>
    <div class="legend">
        <span class="legend-item"><i class="dot seg-new"></i> Chờ giải quyết <strong>{{ $waiting }}</strong></span>
        <span class="legend-item"><i class="dot seg-in_progress"></i> Đang giải quyết <strong>{{ $inProgress }}</strong></span>
        <span class="legend-item"><i class="dot seg-solved"></i> Đã giải quyết <strong>{{ $solved }}</strong></span>
        <span class="legend-item"><i class="dot seg-closed"></i> Đóng <strong>{{ $closed }}</strong></span>
    </div>
</div>
@endsection
@section('aside')
<div class="recent-box">
    <h2>Gần đây</h2>
    <p class="hint">Ticket đã đóng được đánh giá từ 3 sao trở lên</p>
    <div class="card-list">
        @forelse ($recent as $ticket)
            @include('partial.ticket_card', ['ticket' => $ticket])
        @empty
            <p class="empty-text">Chưa có ticket nào để gợi ý.</p>
        @endforelse
    </div>
</div>
@endsection
