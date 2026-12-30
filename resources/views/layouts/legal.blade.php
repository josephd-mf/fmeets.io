<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Furmeets.io</title>
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('logo.png') }}" alt="Furmeets.io"></a>
    </header>
    <main class="legal-main">
        <a href="{{ route('home') }}">&larr; Back to Furmeets.io</a>
        <h1>@yield('title')</h1>
        <p class="section-note">Last updated: December 28, 2026</p>
        @yield('content')
    </main>
    @include('partials.footer')
</body>
</html>
