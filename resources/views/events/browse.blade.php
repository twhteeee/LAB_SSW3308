@extends('layouts.app')
@section('title', 'Browse Events')

@section('content')
<h1 class="h3 mb-3">Browse Events</h1>

{{-- Works without JS: a normal GET form handled by EventBrowseController --}}
<form method="get" action="{{ route('events.browse') }}" class="row g-2 mb-3" data-event-filter-form>
  <div class="col-12 col-md-5">
    <label for="q" class="form-label">Search</label>
    <input id="q" name="q" type="search" class="form-control"
           value="{{ request('q') }}" data-filter="search">
  </div>
  <div class="col-6 col-md-3">
    <label for="category" class="form-label">Category</label>
    <select id="category" name="category" class="form-select" data-filter="category">
      <option value="">All categories</option>
      @foreach ($categories as $c)
        <option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-6 col-md-2">
    <label for="availability" class="form-label">Availability</label>
    <select id="availability" name="availability" class="form-select" data-filter="availability">
      <option value="">All</option>
      <option value="available" @selected(request('availability') === 'available')>Seats available</option>
    </select>
  </div>
  <div class="col-12 col-md-2 d-flex align-items-end">
    <button class="btn btn-danger w-100">Filter</button>
  </div>
</form>

<p class="text-muted" data-result-count>Showing {{ $events->count() }} events</p>
<div class="visually-hidden" aria-live="polite" aria-atomic="true" data-filter-status></div>

<div class="row g-3" data-event-list>
  @foreach ($events as $event)
    <div class="col-12 col-md-6 col-lg-4"
         data-event-card
         data-title="{{ Str::lower($event->title) }}"
         data-category="{{ $event->category }}"
         data-available="{{ $event->isFull() ? 'false' : 'true' }}">
      <div class="card h-100 shadow-sm">
        <div class="card-body">
          <span class="badge text-bg-secondary mb-2">{{ $event->category }}</span>
          <h2 class="h5 card-title">{{ $event->title }}</h2>
          <p class="card-text mb-2">{{ $event->starts_at->format('d M Y, g:i A') }} · {{ $event->venue }}</p>
          <span class="badge text-bg-{{ $event->isFull() ? 'danger' : 'success' }}">
            {{ $event->isFull() ? 'Full' : $event->seatsLeft().' seats left' }}
          </span>
        </div>
      </div>
    </div>
  @endforeach
</div>

<p class="alert alert-info mt-3" data-empty-message @if ($events->isNotEmpty()) hidden @endif>
  No events match your filters.
</p>
@endsection