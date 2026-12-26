<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f5f5f4; color: #1c1917; margin: 0; padding: 2rem 1rem; }
        main { max-width: 24rem; margin: 8vh auto; padding: 2rem; background: white; border-radius: .5rem; box-shadow: 0 1px 6px #0002; }
        h1 { margin-top: 0; }
        label { display: block; margin-top: 1rem; }
        input { box-sizing: border-box; display: block; width: 100%; margin-top: .35rem; padding: .65rem; border: 1px solid #78716c; border-radius: .25rem; font: inherit; }
        button { margin-top: 1.5rem; padding: .65rem 1rem; background: #1c1917; color: white; border: 0; border-radius: .25rem; font: inherit; cursor: pointer; }
        [role="alert"] { color: #991b1b; }
    </style>
</head>
<body>
    <main>
        <h1>Sign in</h1>
        <p>Sign in to your account.</p>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="post" action="{{ url('/login') }}">
            @csrf
            <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
            <button type="submit">Sign in</button>
        </form>
        <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
    </main>
</body>
</html>
