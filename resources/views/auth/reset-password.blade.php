<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password - Furmeets.io</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>Reset password</h1>
        @if ($errors->any()) <p class="error" role="alert">{{ $errors->first() }}</p> @endif
        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
            <label for="password">New password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <label for="password-confirmation">Confirm password</label>
            <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            <button type="submit" class="primary-button">Reset password</button>
        </form>
    </main>
</body>
</html>
