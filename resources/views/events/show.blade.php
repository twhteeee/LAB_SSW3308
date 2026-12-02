@extends('layouts.app')

@section('title', $events['title'])

@section('content')
    <a href="{{ route('events.index') }}" class="btn btn-link px-0">&larr; Back to events</a>
    <h1>{{ $events['title'] }}</h1>
    <span class="badge text-bg-primary mb-3">{{ $events['category'] }}</span>
    <p>{{ $events['descriptions'] }}</p>
    <ul class="list-group list-group-flush">
        <li class="list-group-item"><strong>Date:</strong> {{ $events['date'] }}</li>
        <li class="list-group-item"><strong>Time:</strong> {{ $events['time'] }}</li>
        <li class="list-group-item"><strong>Venue:</strong> {{ $events['venue'] }}</li>
    </ul>
@endsection