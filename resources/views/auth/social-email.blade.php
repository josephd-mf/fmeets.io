<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify your email - Furmeets.io</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>Finish registration</h1>
        <p>Your provider did not supply a verified email. Enter an email address and verify it to create your account.</p>
        @if ($errors->any()) <p class="error" role="alert">{{ $errors->first() }}</p> @endif
        <form method="post" action="{{ route('registration.social-email') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name', session('registration.social.name')) }}" maxlength="255" required>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
            <button type="submit" class="primary-button">Send verification link</button>
        </form>
        <p><a href="{{ route('login') }}">Back to sign in</a></p>
    </main>
</body>
</html>
