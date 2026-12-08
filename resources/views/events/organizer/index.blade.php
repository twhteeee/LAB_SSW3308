@extends('layouts.app')

@section('title', 'Manage Events')

@section('content')
    @include('events.organizer._flash')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Manage Events</h1>
        <a href="{{ route('organizer.events.create') }}" class="btn btn-brand">New event</a>
    </div>

    <form method="get" action="{{ route('organizer.events.index') }}" class="row g-2 mb-3">
        <div class="col-12 col-md-5">
            <label for="q" class="visually-hidden">Search title</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}"
                   class="form-control @error('q') is-invalid @enderror" placeholder="Search title">
            @error('q')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="status" class="visually-hidden">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-dark">Filter</button>
            <a href="{{ route('organizer.events.index') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Title</th>
                    <th scope="col">Starts</th>
                    <th scope="col">Venue</th>
                    <th scope="col">Seats</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $event)
                    <tr>
                        <td>
                            <a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a>
                        </td>
                        <td>{{ $event->starts_at->format('j M Y, g:i A') }}</td>
                        <td>{{ $event->venue }}</td>
                        <td>{{ $event->seats_taken }} / {{ $event->capacity }}</td>
                        <td>
                            <span class="badge text-bg-{{ $event->badgeColour() }}">{{ ucfirst($event->status) }}</span>
                        </td>
                        <td class="text-nowrap">
                            <a href="{{ route('organizer.events.edit', $event) }}" class="btn btn-sm btn-outline-dark">Edit</a>
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-bs-toggle="modal" data-bs-target="#deleteModal{{ $event->id }}">
                                Delete
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">No events found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $events->links() }}

    {{-- Modals sit outside the table, as Bootstrap recommends --}}
    @foreach ($events as $event)
        @include('events.organizer._delete-modal', ['event' => $event])
    @endforeach
@endsection