@extends('layouts.app')
@section('title', 'Event Explorer')

@section('content')
<h1 class="h3 mb-3">Event Explorer</h1>

{{-- Blade supplies configuration only. Vue owns everything inside this element. --}}
<div id="event-explorer"
     data-api-base="{{ url('/api') }}"
     data-csrf-token="{{ csrf_token() }}"
     data-login-url="{{ route('login') }}"
     data-user="{{ json_encode(auth()->user()?->only(['name', 'email', 'role'])) }}">
    <p class="text-muted">Loading the explorer…</p>
    <noscript>
        This explorer needs JavaScript. <a href="{{ route('events.browse') }}">Use the basic Browse page instead.</a>
    </noscript>
</div>

@vite('resources/js/vue/main.js')
@endsection