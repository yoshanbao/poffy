<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1223">
    <meta name="description" content="Practice everyday weather decisions in Cagayan province and collect a little cat companion.">
    <title>@yield('title', 'Play') · Poffy</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/trail.css') }}">
    <link rel="stylesheet" href="{{ asset('css/adventure.css') }}">
    <link rel="stylesheet" href="{{ asset('css/weather.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pixel.css') }}?v={{ filemtime(public_path('css/pixel.css')) }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
    <script src="{{ asset('js/trail.js') }}" defer></script>
    <script src="{{ asset('js/adventure.js') }}" defer></script>
    @stack('scripts')
</head>
<body class="pixel-world @yield('page-class')">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="nav-wrap">
            <a class="brand" href="{{ route('home') }}" aria-label="Poffy home">
                <img src="{{ asset('images/poffy-scout.svg') }}" width="40" height="40" alt="">
                Poffy
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home', 'game.*', 'weather.*')]) @if(request()->routeIs('home', 'game.*', 'weather.*')) aria-current="page" @endif>Play</a>
                <a href="{{ route('collection') }}" @class(['active' => request()->routeIs('collection')]) @if(request()->routeIs('collection')) aria-current="page" @endif>My buddies</a>
                <a href="{{ route('history') }}" @class(['active' => request()->routeIs('history')]) @if(request()->routeIs('history')) aria-current="page" @endif>History</a>
                <a href="{{ route('guide') }}" @class(['active' => request()->routeIs('guide')]) @if(request()->routeIs('guide')) aria-current="page" @endif>How to play</a>
            </nav>
            <div class="account-nav">
                @auth
                    <a class="login-link" href="{{ route('account.recovery') }}" @if(request()->routeIs('account.recovery')) aria-current="page" @endif>Account recovery</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="text-button" type="submit">Log out</button></form>
                @else
                    <a class="login-link" href="{{ route('login') }}">Log in</a>
                    <a class="button button-small button-outline" href="{{ route('register') }}">Sign up</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main" class="page-wrap">
        @if(session('success'))
            <div class="notice notice-success" role="status">{{ session('success') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div><a class="footer-brand" href="{{ route('home') }}">poffy.</a><span>A little practice for safer days.</span></div>
        <p>Made for Cagayan province <span aria-hidden="true">·</span> An educational weather game</p>
        <p class="footer-note">For official warnings, follow <a href="https://bagong.pagasa.dost.gov.ph/" target="_blank" rel="noopener noreferrer">PAGASA</a> and your local authorities.</p>
    </footer>
</body>
</html>
