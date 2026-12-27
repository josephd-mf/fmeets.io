<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account - Furmeets.io</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a href="{{ route('home') }}"><img class="auth-logo" src="{{ asset('logo.png') }}" alt="Furmeets.io"></a>
        <h1>Create an account</h1>
        <p>Register using a provider or your email address.</p>
        @if ($errors->any()) <p class="error" role="alert">{{ $errors->first() }}</p> @endif
        @include('auth.providers')
        <form method="post" action="{{ route('register') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
            <label for="password-confirmation">Confirm password</label>
            <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
            <button type="submit" class="primary-button">Create account</button>
        </form>
        <p>Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </main>
</body>
</html>
