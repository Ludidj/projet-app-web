<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script>window.spaTranslations = @js(trans('interface'));</script>
    @vite(['resources/css/app.css', 'resources/css/spa.css', 'resources/js/spa.js'])
</head>
<body>
    <div id="app"></div>
</body>
</html>
