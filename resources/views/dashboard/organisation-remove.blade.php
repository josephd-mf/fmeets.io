@extends('layouts.dashboard')

@section('title', 'Remove organisation')

@section('content')
    <h1>Remove {{ $organisation->name }}</h1>
    <section class="dashboard-panel">
        <h2>Confirm removal</h2>
        <p>Removing this organisation permanently deletes all of its events from the site. Its linked channels and association codes will also be deleted. This cannot be undone.</p>
        <form method="post" action="{{ route('dashboard.organisations.destroy', $organisation) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="primary-button danger-button">Permanently remove organisation</button>
        </form>
        <p><a href="{{ route('dashboard.organisations.show', $organisation) }}">Cancel</a></p>
    </section>
@endsection
