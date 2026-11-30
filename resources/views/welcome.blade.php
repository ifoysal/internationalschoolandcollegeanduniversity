<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="erp-login-wrap">
    <div class="text-center text-white">
        <h1 class="display-6 fw-bold">{{ config('app.name') }}</h1>
        <p class="mb-4 opacity-75">Multi-campus institutional management for school, college &amp; university</p>
        <a href="{{ route('login') }}" class="btn btn-light btn-lg px-4">Sign in</a>
    </div>
</div>
</body>
</html>
