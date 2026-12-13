<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.partials.head')
    <title>@yield('title', 'Welcome') | ScopeAnchor</title>
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="text-2xl font-semibold text-blue-600">ScopeAnchor</a>
        <p class="mb-8 mt-1 text-sm text-gray-500">Agree on the scope. Stay on the scope.</p>

        <div class="card w-full max-w-md !p-6">
            <x-flash />
            @yield('content')
        </div>
    </div>
</body>
</html>
