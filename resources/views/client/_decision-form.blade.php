{{--
    Shared decision form for the client pages.
    Needs: $action, $otherValue ('changes' or 'reject'), $approveTitle, $approveHelp,
           $otherTitle, $otherHelp, $noteLabel, $confirmText
--}}
<form method="POST" action="{{ $action }}" class="space-y-4" data-decision-form data-loading="Sending...">
    @csrf

    <div class="space-y-3">
        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 p-3 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
            <input type="radio" name="decision" value="approve" class="mt-1" @checked(old('decision') === 'approve')>
            <span>
                <span class="block text-sm font-medium">{{ $approveTitle }}</span>
                <span class="block text-xs text-gray-500">{{ $approveHelp }}</span>
            </span>
        </label>

        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 p-3 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
            <input type="radio" name="decision" value="{{ $otherValue }}" class="mt-1" @checked(old('decision') === $otherValue)>
            <span>
                <span class="block text-sm font-medium">{{ $otherTitle }}</span>
                <span class="block text-xs text-gray-500">{{ $otherHelp }}</span>
            </span>
        </label>
    </div>

    <div data-show-when="approve" class="space-y-4">
        <div>
            <label for="signed_name" class="label">Type your full name to sign</label>
            <input id="signed_name" name="signed_name" type="text" class="input" maxlength="100"
                   value="{{ old('signed_name') }}" autocomplete="name">
        </div>

        <label class="flex items-start gap-2 text-sm text-gray-700">
            <input type="checkbox" name="confirm" value="1" class="mt-1 rounded border-gray-300">
            <span>{{ $confirmText }}</span>
        </label>
    </div>

    <div data-show-when="{{ $otherValue }}">
        <label for="note" class="label">{{ $noteLabel }}</label>
        <textarea id="note" name="note" rows="3" class="input" maxlength="1000">{{ old('note') }}</textarea>
    </div>

    <div class="flex items-center justify-between gap-4">
        <p class="text-xs text-gray-500">Your name, the date and your IP address are saved as a record of your decision.</p>
        <button type="submit" class="btn btn-primary shrink-0">Send decision</button>
    </div>
</form>
