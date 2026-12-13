@extends('layouts.guest')

@section('title', 'Log in')

@section('content')
    <h1 class="mb-4 text-lg font-semibold">Log in to your account</h1>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" data-loading="Logging in...">
        @csrf

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="email">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="label">Password</label>
            <input id="password" name="password" type="password" class="input" required autocomplete="current-password">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" name="remember" value="1" class="rounded border-gray-300">
            Remember me
        </label>

        <button type="submit" class="btn btn-primary w-full">Log in</button>
    </form>

    <p class="mt-4 text-center text-sm text-gray-600">
        New here?
        <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:underline">Create an account</a>
    </p>
@endsection
