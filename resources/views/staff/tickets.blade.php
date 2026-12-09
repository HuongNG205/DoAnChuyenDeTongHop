@extends('layouts.app')
@section('title', 'Danh sách Ticket')
@section('content')
<div class="page-head">
    <h1 class="page-title">Danh sách Ticket</h1>
</div>
<div class="toolbar">
    @include('partial.search_box', ['action' => route('staff.tickets.index'), 'placeholder' => 'Tìm theo mã, tiêu đề hoặc trạng thái'])
    @include('partial.ticket_filter', ['action' => route('staff.tickets.index')])
</div>
@include('partial.ticket_table', ['tickets' => $tickets, 'mode' => 'staff'])
@endsection
