@extends('layouts.app')

@section('title', 'Edit event')

@section('content')
    <h1 class="h3 mb-3">Edit event</h1>
    @include('events.organizer._form')
@endsection