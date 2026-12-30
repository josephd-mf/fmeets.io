<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Furmeets.io</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}?v={{ filemtime(public_path('site.css')) }}">
</head>
<body>
    <header class="site-header site-header-signed-in">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('logo.png') }}" alt="Furmeets.io"></a>
        <div class="account">
            <a class="account-link" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="account-link" href="{{ route('account.edit') }}">Manage account</a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="header-button" type="submit">Sign out</button>
            </form>
        </div>
    </header>
    <main class="dashboard-main">
        @if (session('status')) <p class="notice" role="status">{{ session('status') }}</p> @endif
        @if ($errors->any())
            <div class="notice error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    @include('partials.footer')
</body>
</html>
