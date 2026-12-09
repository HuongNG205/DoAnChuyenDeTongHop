@extends('layouts.app')
@section('title', $user->name)
{{-- Biến: $user, $tickets (paginator ticket của user, đã load rating) --}}
@section('content')
<div class="back-head back-head-left">
    <a href="{{ route('admin.users.index') }}" class="back-link" aria-label="Quay lại">@include('partial.icon', ['name' => 'arrow-left'])</a>
    <h1 class="page-title">{{ $user->name }}</h1>
</div>
<div class="panel narrow">
    @include('partial.form.user', ['user' => $user, 'action' => route('admin.users.update', $user), 'admin' => true])
</div>
<hr class="divider">
<h2 class="title-sm mb-5">Tổng số Ticket: {{ $tickets->total() }}</h2>
@include('partial.ticket_table', ['tickets' => $tickets, 'mode' => 'customer'])
@endsection
