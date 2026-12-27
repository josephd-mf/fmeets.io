<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $organisation->name }} events</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body class="embed-body">
    <main class="embed-main">
        <h1>{{ $organisation->name }} events</h1>
        <p>Times shown in {{ $timezone }}.</p>
        @forelse ($events as $event)
            <article class="embed-event">
                <strong>{{ $event->description }}</strong>
                <p>{{ \Carbon\CarbonImmutable::parse($event->event_start)->format('D, j M Y H:i') }}
                    &ndash; {{ \Carbon\CarbonImmutable::parse($event->event_end)->format('D, j M Y H:i') }} ({{ $timezone }})</p>
            </article>
        @empty
            <p>No upcoming events.</p>
        @endforelse
    </main>
</body>
</html>
