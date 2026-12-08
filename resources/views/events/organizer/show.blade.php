@extends('layouts.app')

@section('title', $event->title)

@section('content')
    @include('events.organizer._flash')

    <a href="{{ route('organizer.events.index') }}" class="btn btn-link px-0">&larr; Back to events</a>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3">{{ $event->title }}</h1>
            <span class="badge text-bg-{{ $event->badgeColour() }}">{{ ucfirst($event->status) }}</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('organizer.events.edit', $event) }}" class="btn btn-outline-dark">Edit</a>
            <button type="button" class="btn btn-outline-danger"
                    data-bs-toggle="modal" data-bs-target="#deleteModal{{ $event->id }}">Delete</button>
        </div>
    </div>

    <p>{{ $event->description }}</p>

    <ul class="list-group list-group-flush mb-4">
        <li class="list-group-item"><strong>Starts:</strong> {{ $event->starts_at->format('j M Y, g:i A') }}</li>
        <li class="list-group-item"><strong>Venue:</strong> {{ $event->venue }}</li>
        <li class="list-group-item">
            <strong>Seats:</strong> {{ $event->seats_taken }} / {{ $event->capacity }}
            ({{ $event->seatsLeft() }} left)
        </li>
    </ul>

    <h2 class="h5">Register an attendee</h2>

    @if ($event->status !== 'published')
        <div class="alert alert-secondary">Registration is closed because this event is {{ $event->status }}.</div>
    @elseif ($event->isFull())
        <div class="alert alert-warning">This event is full.</div>
    @else
        <form action="{{ route('organizer.events.registrations.store', $event) }}" method="post" class="row g-3" novalidate>
            @csrf

            <div class="col-12 col-md-4">
                <label for="name" class="form-label">Name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="attendance_mode" class="form-label">Attendance mode</label>
                <select id="attendance_mode" name="attendance_mode"
                        class="form-select @error('attendance_mode') is-invalid @enderror">
                    <option value="">Choose...</option>
                    @foreach (\App\Models\Registration::ATTENDANCE_MODES as $value => $label)
                        <option value="{{ $value }}" @selected(old('attendance_mode') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('attendance_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-brand">Register</button>
            </div>
        </form>
    @endif

    <h2 class="h5 mt-4">Registrations ({{ $event->registrations->count() }})</h2>
    <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Mode</th>
                    <th scope="col">Registered</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($event->registrations as $registration)
                    <tr>
                        <td>{{ $registration->name }}</td>
                        <td>{{ $registration->email }}</td>
                        <td>{{ $registration->attendanceModeLabel() }}</td>
                        <td>{{ $registration->created_at->format('j M Y, g:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center">No registrations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('events.organizer._delete-modal', ['event' => $event])
@endsection