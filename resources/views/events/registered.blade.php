@extends('layouts.app')

@section('title', 'Registration Result')

@section('body_class', 'bg-' . $event['colour'] . '-subtle')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-8">

            <div class="card border-{{ $event['colour'] }} shadow">
                <div class="card-header text-bg-{{ $event['colour'] }} fs-5">
                    <span aria-hidden="true">{{ $event['icon'] }}</span>
                    {{ $event['title'] }}
                </div>

                <div class="card-body">
                    <h1 class="h4">Thank you, {{ $registration['name'] }}!</h1>
                    <p>Your interest has been successfully registered. {{ $event['message'] }}</p>

                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item"><strong>Date:</strong> {{ $event['date'] }}</li>
                        <li class="list-group-item"><strong>Time:</strong> {{ $event['time'] }}</li>
                        <li class="list-group-item"><strong>Attendance mode:</strong> {{ \App\Models\Registration::ATTENDANCE_MODES[$registration['attendance_mode']] }}</li>
                        @if ($registration['attendance_mode'] === 'online')
                            <li class="list-group-item"><strong>Joining:</strong> The online joining link will be sent to {{ $registration['email'] }}.</li>
                        @else
                            <li class="list-group-item"><strong>Venue:</strong> {{ $event['venue'] }}</li>
                        @endif
                    </ul>

                    <h2 class="h6">Before you go</h2>
                    <ul>
                        @foreach ($event['tips'] as $tip)
                            <li>{{ $tip }}</li>
                        @endforeach
                    </ul>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('events.index') }}" class="btn btn-{{ $event['colour'] }}">Back to Main Page</a>
                        <a href="{{ route('events.index') }}#register" class="btn btn-outline-{{ $event['colour'] }}">Register Another Event</a>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection