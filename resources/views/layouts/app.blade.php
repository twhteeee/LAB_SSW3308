<!doctype html>
<html lang='en'>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Campus Event Portal')</title>

    <!--Bootstrap Reference-->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
      crossorigin="anonymous"
    />
    <link href="{{ asset('css/custom.css') }}" rel="stylesheet">
    @vite('resources/js/app.js')
</head>
<body class="@yield('body_class')">
    <nav class="navbar navbar-expand-lg navbar-dark bg-brand">
        <div class="container">
        <a class="navbar-brand" href="{{ route('events.index') }}">Campus Event Portal</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ route('events.index') }}#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('events.index') }}#featured-events">Events</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('events.index') }}#schedule">Schedule</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('events.index') }}#register">Register</a></li>
                    @can('create', App\Models\Event::class)
                        <li class="nav-item"><a class="nav-link" href="{{ route('organizer.events.index') }}">Manage Events</a></li>
                    @endcan
                    <li class="nav-item"><a class="nav-link" href="{{ route('events.browse') }}">Browse</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('explorer') }}">Explorer</a></li>
                    @auth
                        <li class="nav-item"><span class="navbar-text me-2">{{ auth()->user()->name }}</span></li>
                        <li class="nav-item">
                            <form method="post" action="{{ route('logout') }}">@csrf
                                <button class="btn btn-link nav-link">Logout</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Login</a></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @yield('content')
    </main>

    <footer class="bg-light py-3 text-center">
      <p class="mb-0">&copy; 2026 Campus Events Portal</p>
    </footer>

    <!--Latest Javascript-->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y"
      crossorigin="anonymous"
    ></script>
</body>
</html>