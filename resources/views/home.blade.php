<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Furmeets.io</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body>
    <header class="site-header @auth site-header-signed-in @endauth">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('logo.png') }}" alt="Furmeets.io"></a>
        <div class="account">
            @auth
                <span>Signed in as {{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <a class="account-link" href="{{ route('dashboard') }}">Dashboard</a>
                <a class="account-link" href="{{ route('connections') }}">Connected accounts</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="header-button" type="submit">Sign out</button>
                </form>
            @else
                <a class="header-button" id="login-link" href="{{ route('login') }}">Login</a>
            @endauth
        </div>
    </header>

    <main>
        <section class="search-section" aria-label="Search by organisation">
            <label class="sr-only" for="organisation-search">Search for organisation</label>
            <div class="search-input-wrap">
                <img id="selected-organisation-logo" alt="" hidden>
                <input id="organisation-search" type="search" placeholder="Search for organisation" maxlength="100"
                    role="combobox" aria-autocomplete="list" aria-expanded="false"
                    aria-controls="organisation-results" autocomplete="off">
            </div>
            <ul id="organisation-results" class="search-results" role="listbox" aria-label="Organisations" hidden></ul>
            <p id="search-status" class="search-status" role="status" aria-live="polite"></p>
        </section>

        <section class="events-section" aria-labelledby="events-heading">
            <h1 id="events-heading">Events this week</h1>
            <p class="section-note">Upcoming and ongoing events in the next 7 days. Times shown in {{ $timezone }}.</p>
            <div class="map-frame">
                <div id="event-map" aria-label="Map of this week's events"></div>
                <p id="map-status" role="status" aria-live="polite">Loading map...</p>
            </div>
            <div class="events-heading-row">
                <h2>Upcoming events</h2>
                <button id="clear-filter" type="button" class="text-button" hidden>Show all organisations</button>
            </div>
            <p id="empty-events" @if ($events->isNotEmpty()) hidden @endif>No events found for this week.</p>
            <ul class="event-list" id="event-list">
                @foreach ($events as $event)
                    <li data-organisation-id="{{ $event['organisationId'] }}">
                        <img class="event-logo" src="{{ $event['logoUrl'] }}" alt="">
                        <strong>{{ $event['organisation'] }}</strong>
                        <p>{{ $event['description'] }}</p>
                        <p>{{ $event['start'] }} &ndash; {{ $event['end'] }} ({{ $timezone }})</p>
                        <p>{{ $event['address'] }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="about-section" aria-labelledby="about-heading">
            <h2 id="about-heading">What is Furmeets.io?</h2>
            <p>Furmeets.io helps the furry community find and share meetups and events. Browse upcoming events, see where they are happening, and search for organisations hosting them.</p>
            <p>Organisers can create an account to manage their organisation and publish event details. Event listings and organisation information are publicly visible so people can discover local meetups.</p>
        </section>
    </main>

    @include('partials.footer')

    @guest
        <dialog id="login-dialog" aria-labelledby="login-title">
            <div class="dialog-heading">
                <h2 id="login-title">Sign in</h2>
                <button type="button" id="close-login" class="close-button" aria-label="Close sign in">&times;</button>
            </div>
            <p>Sign in to your account.</p>
            @include('auth.providers')
            @if ($errors->any())
                <p class="error" role="alert">{{ $errors->first() }}</p>
            @endif
            <form method="post" action="{{ url('/login') }}">
                @csrf
                <label for="login-email">Email</label>
                <input id="login-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
                <label for="login-password">Password</label>
                <input id="login-password" type="password" name="password" autocomplete="current-password" required>
                <button type="submit" class="primary-button">Sign in</button>
            </form>
            <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
            <p>New here? <a href="{{ route('register') }}">Create an account</a></p>
        </dialog>
    @endguest

    <script>
        window.furmeetsPage = {
            events: {{ Illuminate\Support\Js::from($events) }},
            searchUrl: {{ Illuminate\Support\Js::from(route('organisations.search')) }},
            logoUrl: {{ Illuminate\Support\Js::from(asset('logo.png')) }},
            mapsKey: {{ Illuminate\Support\Js::from($mapsKey) }},
            timezone: {{ Illuminate\Support\Js::from($timezone) }},
            openLogin: {{ $errors->any() && auth()->guest() ? 'true' : 'false' }}
        };
    </script>
    <script src="{{ asset('site.js') }}" defer></script>
</body>
</html>
