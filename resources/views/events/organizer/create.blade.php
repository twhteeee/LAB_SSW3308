@extends('layouts.app')

@section('title', 'New event')

@section('content')
    <h1 class="h3 mb-3">New event</h1>
    @include('events.organizer._form')
@endsection