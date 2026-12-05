<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'A Mixtape for You')</title>
<link rel="icon" href="@yield('icon', asset('assets/flower-0.svg'))">
<link rel="stylesheet" href="{{ asset('assets/site.css') }}">
<link rel="stylesheet" href="{{ asset('assets/room.css') }}">
@if (is_file(public_path('build/manifest.json')) || is_file(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <script type="module" data-fallback src="{{ asset('assets/app.js') }}"></script>
@endif
</head>
<body class="@yield('body')">
@yield('body-content')
</body>
</html>