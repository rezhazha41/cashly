<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-gray-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Cashly') }} - Self Order</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-gray-900 bg-gray-100 min-h-screen">
    <!-- Centered mobile container -->
    <div class="w-full max-w-md mx-auto bg-slate-50 min-h-screen shadow-2xl relative flex flex-col pt-safe pb-safe">
        {{ $slot }}
    </div>
</body>
</html>
