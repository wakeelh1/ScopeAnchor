<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | ScopeAnchor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    <header class="border-b border-gray-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-8">
                <a href="{{ route('home') }}" class="text-lg font-semibold text-blue-600">ScopeAnchor</a>

                <nav class="hidden items-center gap-6 text-sm md:flex">
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.users.index') }}"
                           class="{{ request()->routeIs('admin.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">Users</a>
                    @else
                        <a href="{{ route('dashboard') }}"
                           class="{{ request()->routeIs('dashboard') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">Dashboard</a>
                        <a href="{{ route('projects.index') }}"
                           class="{{ request()->routeIs('projects.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">Projects</a>
                    @endif
                </nav>
            </div>

            <div class="hidden items-center gap-4 text-sm md:flex">
                <span class="text-gray-600">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Log out</button>
                </form>
            </div>

            <button type="button" data-nav-toggle class="rounded-md border border-gray-300 px-3 py-1.5 text-sm md:hidden" aria-label="Open menu">
                Menu
            </button>
        </div>

        <div data-nav-menu class="hidden border-t border-gray-200 px-4 py-3 text-sm md:hidden">
            <div class="flex flex-col gap-3">
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.users.index') }}" class="text-gray-700">Users</a>
                @else
                    <a href="{{ route('dashboard') }}" class="text-gray-700">Dashboard</a>
                    <a href="{{ route('projects.index') }}" class="text-gray-700">Projects</a>
                @endif
                <span class="text-gray-500">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary w-full">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        <x-flash />
        @yield('content')
    </main>
</body>
</html>
