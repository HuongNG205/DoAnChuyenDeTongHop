@extends('layouts.app')
@section('title', 'Sửa Ticket ' . $ticket->track_id)
@section('content')
<div class="back-head">
    <a href="{{ route('tickets.show', $ticket) }}" class="back-link" aria-label="Quay lại">@include('partial.icon', ['name' => 'arrow-left'])</a>
    <h1 class="page-title">Sửa Ticket <span class="mono">{{ $ticket->track_id }}</span></h1>
</div>
@include('partial.form.ticket', ['ticket' => $ticket])
@endsection
