<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connected accounts - Furmeets.io</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>Connected accounts</h1>
        <p>Connect a provider to use it when signing in.</p>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p class="error" role="alert">{{ $errors->first() }}</p> @endif
        <div class="provider-list">
            @foreach (['telegram' => 'Telegram', 'discord' => 'Discord', 'google' => 'Google'] as $provider => $label)
                @if (in_array($provider, $connected, true))
                    <p>{{ $label }} connected</p>
                @else
                    <form method="post" action="{{ route('social.connect', $provider) }}">
                        @csrf
                        <button class="provider-button" type="submit">Connect {{ $label }}</button>
                    </form>
                @endif
            @endforeach
        </div>
        <p><a href="{{ route('home') }}">Back to home</a></p>
    </main>
</body>
</html>
