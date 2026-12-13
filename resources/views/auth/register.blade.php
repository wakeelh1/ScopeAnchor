@extends('layouts.guest')

@section('title', 'Create account')

@section('content')
    <h1 class="mb-4 text-lg font-semibold">Create your freelancer account</h1>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4" data-loading="Creating account...">
        @csrf

        <div>
            <label for="name" class="label">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" class="input" required autofocus autocomplete="name">
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required autocomplete="email">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="label">Password</label>
            <input id="password" name="password" type="password" class="input" required autocomplete="new-password">
            <p class="mt-1 text-xs text-gray-500">At least 8 characters, with letters and numbers.</p>
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="input" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary w-full">Create account</button>
    </form>

    <p class="mt-4 text-center text-sm text-gray-600">
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-blue-600 hover:underline">Log in</a>
    </p>
@endsection
