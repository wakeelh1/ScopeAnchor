<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.partials.head')
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Project approval') | ScopeAnchor</title>
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    <header class="border-b border-gray-200 bg-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
            <span class="text-lg font-semibold text-blue-600">ScopeAnchor</span>
            <span class="text-xs text-gray-500">Secure project approval page</span>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-8">
        <x-flash />
        @yield('content')
    </main>
</body>
</html>
