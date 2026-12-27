@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    <p>Welcome, {{ auth()->user()->name }}.</p>
    <div class="dashboard-actions">
        <a class="dashboard-button" href="{{ route('account.edit') }}">Manage account</a>
        <a class="dashboard-button" href="{{ route('dashboard.organisations.create') }}">Create organisation</a>
    </div>
    <section class="dashboard-panel">
        <h2>Your organisations</h2>
        @forelse ($organisations as $organisation)
            <p><a href="{{ route('dashboard.organisations.show', $organisation) }}">{{ $organisation->name }}</a></p>
        @empty
            <p>You haven't created any organisations yet.</p>
        @endforelse
    </section>
@endsection
