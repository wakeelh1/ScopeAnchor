@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <h1 class="mb-6 text-xl font-semibold">Users</h1>

    <div class="card divide-y divide-gray-100 !p-0">
        @foreach ($users as $user)
            <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="font-medium">
                        {{ $user->name }}
                        @if ($user->is(auth()->user()))
                            <span class="text-xs text-gray-500">(you)</span>
                        @endif
                    </p>
                    <p class="text-sm text-gray-500">{{ $user->email }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ ucfirst($user->role) }} &middot; {{ $user->projects_count }}
                        {{ \Illuminate\Support\Str::plural('project', $user->projects_count) }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @if ($user->is_active)
                        <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Active</span>
                    @else
                        <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Inactive</span>
                    @endif

                    @unless ($user->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.users.toggle', $user) }}"
                              data-confirm="{{ $user->is_active ? 'Deactivate this account?' : 'Activate this account?' }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn {{ $user->is_active ? 'btn-danger' : 'btn-secondary' }}">
                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endsection
