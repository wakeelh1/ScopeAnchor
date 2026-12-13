@extends('layouts.app')

@section('title', 'Edit scope')

@section('content')
    <a href="{{ route('projects.show', $project) }}" class="link text-sm">&larr; Back to project</a>

    <div class="mb-6 mt-3">
        <h1 class="text-xl font-semibold">Scope for {{ $project->title }}</h1>
        <p class="mt-1 text-sm text-gray-500">Version {{ $version->version_number }} &middot; Draft</p>
    </div>

    @if ($version->client_note)
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-medium">The client asked for changes</p>
            <p class="mt-1">{{ $version->client_note }}</p>
        </div>
    @endif

    <section class="card mb-6">
        <h2 class="mb-4 font-semibold">Add an item</h2>

        <form method="POST" action="{{ route('projects.scope.items.store', $project) }}" class="space-y-4" data-loading="Adding...">
            @csrf

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="type" class="label">Type</label>
                    <select id="type" name="type" class="input">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="title" class="label">Title</label>
                    <input id="title" name="title" type="text" class="input" maxlength="150" required
                           value="{{ old('title') }}" placeholder="e.g. Homepage design">
                </div>
            </div>

            <div>
                <label for="description" class="label">Details <span class="font-normal text-gray-400">(optional)</span></label>
                <textarea id="description" name="description" rows="2" class="input" maxlength="1000"
                          placeholder="Anything that makes this item clear.">{{ old('description') }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary">Add item</button>
            </div>
        </form>

        <p class="mt-4 border-t border-gray-100 pt-4 text-xs text-gray-500">
            <strong class="font-medium text-gray-700">Deliverable</strong> is work you will do.
            <strong class="font-medium text-gray-700">Exclusion</strong> is work that is clearly not included.
            <strong class="font-medium text-gray-700">Note</strong> is any other agreed detail.
        </p>
    </section>

    <section class="card mb-6">
        <h2 class="mb-4 font-semibold">Items in this version</h2>

        @forelse ($version->items as $item)
            <div class="border-b border-gray-100 py-4 first:pt-0 last:border-0 last:pb-0">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $item->title }}</p>
                        @if ($item->description)
                            <p class="mt-0.5 text-sm text-gray-500">{{ $item->description }}</p>
                        @endif
                    </div>
                    <x-status-badge :status="$item->type" />
                </div>

                <div class="mt-3 flex items-center gap-4 text-sm">
                    <details class="group w-full">
                        <summary class="link inline-block cursor-pointer list-none">Edit</summary>

                        <form method="POST" action="{{ route('projects.scope.items.update', [$project, $item]) }}"
                              class="mt-3 space-y-4 rounded-md bg-gray-50 p-4">
                            @csrf
                            @method('PUT')

                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label class="label">Type</label>
                                    <select name="type" class="input">
                                        @foreach ($types as $type)
                                            <option value="{{ $type->value }}" @selected($item->type === $type)>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="label">Title</label>
                                    <input name="title" type="text" class="input" maxlength="150" required value="{{ $item->title }}">
                                </div>
                            </div>

                            <div>
                                <label class="label">Details</label>
                                <textarea name="description" rows="2" class="input" maxlength="1000">{{ $item->description }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="btn btn-primary btn-sm">Save item</button>
                            </div>
                        </form>
                    </details>

                    <form method="POST" action="{{ route('projects.scope.items.destroy', [$project, $item]) }}"
                          data-confirm="Remove this item?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="font-medium text-red-600 hover:underline">Remove</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">No items yet. Add your first deliverable above.</p>
        @endforelse
    </section>

    @php
        $hasDeliverable = $version->items->contains(fn ($item) => $item->type === \App\Enums\ScopeItemType::Deliverable);
    @endphp

    <section class="card flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-semibold">Ready to send?</h2>
            <p class="text-sm text-gray-500">
                @if ($hasDeliverable)
                    After you submit, this version is locked and the client can review it.
                @else
                    Add at least one deliverable before you submit.
                @endif
            </p>
        </div>

        @if ($hasDeliverable)
            <form method="POST" action="{{ route('projects.scope.submit', $project) }}"
                  data-confirm="Submit this scope for client approval? You will not be able to edit it after this.">
                @csrf
                <button type="submit" class="btn btn-primary">Submit for approval</button>
            </form>
        @endif
    </section>
@endsection
