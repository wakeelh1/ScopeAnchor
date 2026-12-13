@php
    $editing = isset($project);
@endphp

<form method="POST" action="{{ $editing ? route('projects.update', $project) : route('projects.store') }}"
      class="card space-y-5 !p-6" data-loading="Saving...">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div>
        <label for="title" class="label">Project title</label>
        <input id="title" name="title" type="text" class="input" required maxlength="150"
               value="{{ old('title', $project->title ?? '') }}" placeholder="e.g. Bakery website">
        @error('title') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="client_name" class="label">Client name</label>
            <input id="client_name" name="client_name" type="text" class="input" required maxlength="100"
                   value="{{ old('client_name', $project->client_name ?? '') }}">
            @error('client_name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="client_email" class="label">Client email <span class="font-normal text-gray-400">(optional)</span></label>
            <input id="client_email" name="client_email" type="email" class="input" maxlength="255"
                   value="{{ old('client_email', $project->client_email ?? '') }}">
            @error('client_email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div class="sm:col-span-1">
            <label for="price" class="label">Price</label>
            <input id="price" name="price" type="number" step="0.01" min="0" class="input" required
                   value="{{ old('price', isset($project) ? $project->price : '') }}">
            @error('price') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="currency" class="label">Currency</label>
            <select id="currency" name="currency" class="input">
                @foreach ($currencies as $currency)
                    <option value="{{ $currency }}" @selected(old('currency', $project->currency ?? 'PKR') === $currency)>
                        {{ $currency }}
                    </option>
                @endforeach
            </select>
            @error('currency') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="deadline" class="label">Deadline <span class="font-normal text-gray-400">(optional)</span></label>
            <input id="deadline" name="deadline" type="date" class="input"
                   value="{{ old('deadline', isset($project) ? $project->deadline?->format('Y-m-d') : '') }}">
            @error('deadline') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="description" class="label">Description <span class="font-normal text-gray-400">(optional)</span></label>
        <textarea id="description" name="description" rows="4" class="input" maxlength="2000"
                  placeholder="A short summary of what this project is about.">{{ old('description', $project->description ?? '') }}</textarea>
        @error('description') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ $editing ? route('projects.show', $project) : route('projects.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create project' }}</button>
    </div>
</form>
