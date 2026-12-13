<!--Use layout/app.blade.php-->
@extends('layouts.app') 

@section('title', 'Events')

@section('content')
    <h1>Welcome to Campus Event Portal</h1>
    <p class="lead">You are able to catch up the campus event via this website.</p>

    <section id="about" class="section-space">
        <h2>About</h2>
        <p>
            The Campus Events Portal brings together everything happening on
            campus in one place, which connecting all students together to have a
            fulfilling campus life.
        </p>
         <p>
          Visit the
          <a href="https://event.upm.edu.my/"
            >University Official Event Website</a>
          to check out the latest official event by UPM.
        </p>
        <p>
          <a href="#featured-events">Click here</a> to have a look on previous
          features event organized by students.
        </p>
        <img src="{{ asset('image/image.png') }}" class="img-fluid rounded mb-3"
            alt="UPM sign and logo on the campus lawn with palm trees and hall at behind">
    </section>

    <section id="featured-events" class="section-space">
        <h2>Featured Events</h2>
        <ul class="row list-unstyled g-4">
            @foreach ($previousEvents as $previous)
                <li class="col-12 col-md-6 col-lg-4">
                    <article class="card h-100">
                        <div class="card-body">
                            <span class="badge text-bg-{{ $previous['badge'] }} mb-2">{{ $previous['category'] }}</span>
                            <h3 class="card-title h5">{{ $previous['title'] }}</h3>
                            <p class="card-text">{{ $previous['description'] }}</p>
                        </div>
                    </article>
                </li>
         @endforeach
        </ul>
    </section>

    <section id="schedule" class="section-space">
        <h2>Upcoming Event Schedule</h2>
        <div class="table-responsive">
            <table class="table table-striped table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Event</th><th scope="col">Date</th>
                        <th scope="col">Time</th><th scope="col">Venue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event['title'] }}</td>
                            <td>{{ $event['date'] }}</td>
                            <td>{{ $event['time'] }}</td>
                            <td>{{ $event['venue'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($errors->any())
        <div id="error-summary" class="alert alert-danger" role="alert" tabindex="-1" data-error-summary>
            <h2 class="h6">Please fix the following:</h2>
            <ul class="mb-0">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
            </ul>
        </div>
    @endif

    <section id="register" class="section-space">
        <h2>Register Your Interest Now</h2>
        <form action="{{ route('registrations.store')}}" method="post" data-registration-form>
        @csrf

            <div class="mb-3">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"
                        class="form-control @error('name') is-invalid @enderror"
                        data-hint-rule="name" data-hint-target="#name-hint" aria-describedby="name-hint">
                    <div id="name-hint" class="invalid-feedback" aria-live="polite"></div>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"
                    class="form-control @error('email') is-invalid @enderror"
                    data-hint-rule="email" data-hint-target="#email-hint" aria-describedby="email-hint">
                <div id="email-hint" class="invalid-feedback" aria-live="polite"></div>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="event_id" class="form-label">Event</label>
                <select id="event_id" name="event_id" class="form-select @error('event_id') is-invalid @enderror" required
                    data-availability-base="{{ url('/events') }}">
                    <option value="">Choose an event</option>
                    @foreach ($events as $event)
                        <option value="{{ $event['id'] }}" @selected(old('event_id') == $event['id'])>
                            {{ $event['title'] }}
                        </option>
                    @endforeach
                </select>
                @error('event_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text mt-1" aria-live="polite" data-availability-status></div>
            </div>

            <fieldset class="mb-3">
                <legend class="form-label fs-6">Attendance mode</legend>
                @foreach (\App\Models\Registration::ATTENDANCE_MODES as $value => $label)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input @error('attendance_mode') is-invalid @enderror" type="radio"
                            id="attendance_mode_{{ $value }}" name="attendance_mode" value="{{ $value }}" required
                            @checked(old('attendance_mode') === $value)>
                        <label class="form-check-label" for="attendance_mode_{{ $value }}">{{ $label }}</label>
                    </div>
                @endforeach
                @error('attendance_mode')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </fieldset>

            <div class="mt-3" data-show-when="in_person">
                <label for="attendance_details" class="form-label">Accessibility or dietary needs (optional)</label>
                    <textarea id="attendance_details" name="attendance_details" rows="3" maxlength="200"
                        class="form-control" data-counter="#details-count">{{ old('attendance_details') }}</textarea>
                <div id="details-count" class="form-text">200 characters remaining</div>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox"
                    id="terms" name="terms" value="1" required @checked(old('terms'))>
                <label class="form-check-label" for="terms">I accept the terms and conditions</label>
                @error('terms')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-brand">Submit</button>
        </form>
    </section>
@endsection