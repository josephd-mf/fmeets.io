@extends('layouts.dashboard')

@section('title', $organisation->name)

@section('content')
    <h1>{{ $organisation->name }}</h1>
    <p><a href="{{ route('dashboard.organisations.edit', $organisation) }}">Edit organisation details</a></p>
    <section class="dashboard-panel">
        <h2>Association code</h2>
        <p>Generate a one-time code to connect an external channel. It expires after 30 minutes.</p>
        @if (session('association'))
            <p role="status">Code: <strong>{{ session('association.code') }}</strong><br>
                Expires: {{ session('association.expires_at') }}. Copy it now; it won't be shown again.</p>
        @endif
        <form method="post" action="{{ route('dashboard.organisations.association', $organisation) }}">
            @csrf
            <button type="submit" class="primary-button">Generate association code</button>
        </form>
    </section>
    <section class="dashboard-panel">
        <h2>Create event</h2>
        <p>Times are in {{ $timezone }}.</p>
        <form method="post" action="{{ route('dashboard.organisations.events', $organisation) }}">
            @csrf
            <label for="description">Event description</label>
            <input id="description" name="description" value="{{ old('description') }}" maxlength="255" required>
            <label for="event-start">Start</label>
            <input id="event-start" type="datetime-local" name="event_start" value="{{ old('event_start') }}" required>
            <label for="event-end">End</label>
            <input id="event-end" type="datetime-local" name="event_end" value="{{ old('event_end') }}" required>
            <button type="submit" class="primary-button">Create event</button>
        </form>
        <h3>Events</h3>
        @forelse ($events as $event)
            <div class="dashboard-event">
                <strong>{{ $event->description }}</strong>
                <p>{{ \Carbon\CarbonImmutable::parse($event->event_start)->format('D, j M Y H:i') }}
                    &ndash; {{ \Carbon\CarbonImmutable::parse($event->event_end)->format('D, j M Y H:i') }} ({{ $timezone }})</p>
            </div>
        @empty
            <p>No events yet.</p>
        @endforelse
    </section>
    <section class="dashboard-panel">
        <h2>Embed events</h2>
        <p>Anyone with this iframe can see your upcoming and ongoing events.</p>
        <label for="embed-code">Iframe code</label>
        <textarea id="embed-code" rows="4" readonly>{{ '<iframe src="'.route('embed.organisations.show', $organisation).'" title="Upcoming events" width="100%" height="500" loading="lazy"></iframe>' }}</textarea>
        <p><a href="{{ route('embed.organisations.show', $organisation) }}" target="_blank" rel="noopener">Preview event embed</a></p>
    </section>
    <section class="dashboard-panel">
        <h2>Remove organisation</h2>
        <p>Removing this organisation permanently deletes all of its events from the site.</p>
        <a href="{{ route('dashboard.organisations.remove', $organisation) }}">Remove organisation</a>
    </section>
@endsection
