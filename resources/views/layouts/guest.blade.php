<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Welcome') | ScopeAnchor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="mb-2 text-2xl font-semibold text-blue-600">ScopeAnchor</a>
        <p class="mb-6 text-sm text-gray-500">Agree on the scope. Stay on the scope.</p>

        <div class="card w-full max-w-md">
            <x-flash />
            @yield('content')
        </div>
    </div>
</body>
</html>
