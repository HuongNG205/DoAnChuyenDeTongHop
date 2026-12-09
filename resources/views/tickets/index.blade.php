@extends('layouts.app')
@section('title', 'Danh sách Ticket')
{{-- Danh sách ticket của chính khách hàng. Controller chỉ hỗ trợ tìm kiếm (q), nên không hiện bộ lọc/sắp xếp. --}}
@section('content')
<div class="page-head">
    <h1 class="page-title">Danh sách Ticket</h1>
    <a href="{{ route('tickets.create') }}" class="btn">@include('partial.icon', ['name' => 'plus', 'size' => 18]) Tạo Ticket</a>
</div>
<div class="toolbar">
    @include('partial.search_box', ['action' => route('tickets.index'), 'placeholder' => 'Tìm theo mã, tiêu đề hoặc trạng thái'])
</div>
@include('partial.ticket_table', ['tickets' => $tickets, 'mode' => 'customer', 'sortable' => false])
@endsection
