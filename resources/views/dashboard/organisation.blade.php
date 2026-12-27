@extends('layouts.dashboard')

@section('title', $organisation->name)

@section('content')
    <h1>{{ $organisation->name }}</h1>
    <img class="organisation-logo" src="{{ \App\Models\Organisation::logoUrl($organisation->logo_path) }}" alt="{{ $organisation->name }} logo">
    <p><a href="{{ route('dashboard.organisations.edit', $organisation) }}">Edit organisation details</a></p>
    <section class="dashboard-panel">
        <h2>Connected channels</h2>
        @forelse ($channels as $channel)
            <div class="dashboard-channel">
                @if (strtolower($channel->platform) === 'telegram')
                    <svg class="channel-icon channel-icon-telegram" width="24" height="24" viewBox="0 0 32 32" aria-hidden="true">
                        <circle cx="16" cy="16" r="16" fill="#229ed9"/>
                        <path d="M6 15.5 25 8l-3.5 16-6-4.5-3 3 .5-5 8-7-10 6z" fill="#fff"/>
                    </svg>
                @elseif (strtolower($channel->platform) === 'discord')
                    <svg class="channel-icon channel-icon-discord" width="24" height="24" viewBox="0 0 32 32" aria-hidden="true">
                        <circle cx="16" cy="16" r="16" fill="#5865f2"/>
                        <path d="M9 10.5c4-2 10-2 14 0 2 3 3 6.5 3 10-1.6 1.5-3.3 2.4-5.3 3l-1.1-1.8c-2.4.7-4.8.7-7.2 0l-1.1 1.8c-2-.6-3.7-1.5-5.3-3 0-3.5 1-7 3-10z" fill="#fff"/>
                        <circle cx="12.5" cy="16.5" r="1.5" fill="#5865f2"/>
                        <circle cx="19.5" cy="16.5" r="1.5" fill="#5865f2"/>
                    </svg>
                @else
                    <svg class="channel-icon channel-icon-other" width="24" height="24" viewBox="0 0 32 32" aria-hidden="true">
                        <circle cx="16" cy="16" r="16" fill="#555"/>
                        <path d="M12.5 19.5 19.5 12.5M11 22H9a4 4 0 0 1 0-8h4m6 4h4a4 4 0 0 0 0-8h-2" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                @endif
                <div>
                    <strong>{{ ucfirst($channel->platform) }}</strong>
                    @if (! $channel->is_active) <span>(inactive)</span> @endif
                    <p>ID: {{ $channel->external_id }}</p>
                    <p>Associated: {{ $channel->verified_at ? $channel->verified_at->copy()->timezone($timezone)->format('D, j M Y H:i T') : 'Date unavailable' }}</p>
                </div>
                <form method="post" action="{{ route('dashboard.organisations.channels.unlink', [$organisation, $channel->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="primary-button danger-button channel-unlink" aria-label="Unlink {{ $channel->platform }} channel {{ $channel->external_id }}">Unlink</button>
                </form>
            </div>
        @empty
            <p>No connected channels yet.</p>
        @endforelse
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
