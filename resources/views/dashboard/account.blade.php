@extends('layouts.dashboard')

@section('title', 'Manage account')

@section('content')
    <h1>Manage account</h1>
    <section class="dashboard-panel">
        <h2>Profile</h2>
        <form method="post" action="{{ route('account.update') }}">
            @csrf
            @method('PATCH')
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="255" required>
            <button type="submit" class="primary-button">Save name</button>
        </form>
        <p><a href="{{ route('connections') }}">Manage connected accounts</a></p>
    </section>
    <section class="dashboard-panel">
        <h2>Email address</h2>
        <p>Current email: {{ auth()->user()->email }}</p>
        <p>Your current email remains in use until you verify the new address. Open the link while signed in.</p>
        <form method="post" action="{{ route('account.email.request') }}">
            @csrf
            <label for="email">New email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
            <button type="submit" class="primary-button">Send verification link</button>
        </form>
    </section>
    <section class="dashboard-panel">
        <h2>Change password</h2>
        <form method="post" action="{{ route('account.password') }}">
            @csrf
            <label for="current-password">Current password</label>
            <input id="current-password" type="password" name="current_password" autocomplete="current-password" required>
            <label for="password">New password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
            <label for="password-confirmation">Confirm new password</label>
            <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
            <button type="submit" class="primary-button">Update password</button>
        </form>
        <p>Don't know your password? Sign out and use “Forgot your password?” to set one by email.</p>
    </section>
@endsection
