<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | Memo</title>
    <link rel="stylesheet" href="{{ asset('css/memo-theme.css') }}">
    @yield('head')
    @include('child.navbar-assets')
    <link rel="stylesheet" href="{{ asset('css/child-portal.css') }}?v={{ filemtime(public_path('css/child-portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/card-feedback.css') }}?v={{ filemtime(public_path('css/card-feedback.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-scene.css') }}?v={{ filemtime(public_path('css/memo-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-guide.css') }}?v={{ filemtime(public_path('css/memo-guide.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-sky.css') }}?v={{ filemtime(public_path('css/memo-sky.css')) }}">
</head>
<body class="memo-child-portal @yield('body-class')">
    @include('memo-sky')
    @yield('content')
    @include('child.guide')
</body>
</html>
