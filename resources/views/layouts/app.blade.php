<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('site.name'))</title>
    <meta name="description" content="@yield('description', config('site.description'))">
    <meta name="theme-color" content="#0f766e">
    <meta property="og:title" content="@yield('title', config('site.name'))">
    <meta property="og:description" content="@yield('description', config('site.description'))">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="container topbar__inner">
            <a class="brand" href="{{ route('home') }}">{{ config('site.name') }}</a>
            <nav class="nav">
                <a href="{{ route('home') }}#features">Features</a>
                <a href="{{ route('home') }}#api">API</a>
                <a href="{{ route('privacy') }}">Privacy</a>
            </nav>
        </div>
    </header>

    <main>@yield('content')</main>

    <footer class="footer">
        <div class="container footer__inner">
            <span>&copy; {{ date('Y') }} {{ config('site.name') }}</span>
            <a href="{{ route('privacy') }}">Privacy policy</a>
        </div>
    </footer>
</body>
</html>
