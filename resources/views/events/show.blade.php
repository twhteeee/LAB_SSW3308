@extends('layouts.app')

@section('title', $event['title'])

@section('content')
    <a href="{{ route('events.index') }}" class="btn btn-link px-0">&larr; Back to events</a>
    <h1>{{ $event['title'] }}</h1>
    <span class="badge text-bg-{{ $event['colour'] }} mb-3">{{ $event['category'] }}</span>
    <p>{{ $event['description'] }}</p>
    <ul class="list-group list-group-flush">
        <li class="list-group-item"><strong>Date:</strong> {{ $event['date'] }}</li>
        <li class="list-group-item"><strong>Time:</strong> {{ $event['time'] }}</li>
        <li class="list-group-item"><strong>Venue:</strong> {{ $event['venue'] }}</li>
    </ul>
@endsection
