@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-4">404</h1>
        <p class="lead">Sorry, we couldn't find that event.</p>
        <a href="{{ route('events.index') }}" class="btn btn-primary">See all events</a>
    </div>
@endsection