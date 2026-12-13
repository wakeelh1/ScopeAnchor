@extends('layouts.app')

@section('title', 'New change request')

@section('content')
    <a href="{{ route('projects.show', $project) }}" class="link text-sm">&larr; Back to project</a>

    <div class="mb-6 mt-3">
        <h1 class="text-xl font-semibold">New client request</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $project->title }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="card lg:col-span-3">
            <form method="POST" action="{{ route('projects.change-requests.store', $project) }}" class="space-y-4"
                  data-loading="Checking with AI...">
                @csrf

                <div>
                    <label for="client_message" class="label">What did the client ask for?</label>
                    <textarea id="client_message" name="client_message" rows="7" class="input" required minlength="10" maxlength="2000"
                              placeholder="Paste the client's message here.">{{ old('client_message') }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">
                        Paste it as it is. English, Urdu and Roman Urdu all work.
                    </p>
                </div>

                <p class="rounded-md bg-blue-50 px-3 py-2 text-sm text-blue-800">
                    The AI answer is only a suggestion. You make the final decision.
                </p>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Check with AI</button>
                </div>
            </form>
        </section>

        <section class="card lg:col-span-2">
            <h2 class="mb-1 font-semibold">Approved scope</h2>
            <p class="mb-4 text-xs text-gray-500">Version {{ $project->approvedVersion->version_number }}</p>
            @include('projects._scope-summary', ['version' => $project->approvedVersion])
        </section>
    </div>
@endsection
