<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>Sign in</h1>
        <p>Sign in to your account.</p>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @include('auth.providers')
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="post" action="{{ url('/login') }}">
            @csrf
            <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
            <button class="primary-button" type="submit">Sign in</button>
        </form>
        <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
        <p>New here? <a href="{{ route('register') }}">Create an account</a></p>
    </main>
</body>
</html>
