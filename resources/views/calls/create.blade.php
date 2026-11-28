<x-layout title="Add call">
    <h1 class="mb-6 text-2xl font-semibold">Add call</h1>

    @if ($expectedCall)
        <p class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2 text-sm text-sky-900">
            Filled in from the expected call “{{ $expectedCall->title }}”. Add the deadline and check the link.
            When you save, it moves out of the expected list.
        </p>
    @endif

    <form method="POST" action="{{ route('calls.store') }}" class="rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @if ($expectedCall)
            <input type="hidden" name="expected_call_id" value="{{ $expectedCall->id }}">
        @endif
        @include('calls._form')

        <div class="mt-6 flex items-center gap-4">
            <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Save call</button>
            <a href="{{ route('calls.index') }}" class="text-sm underline">Cancel</a>
        </div>
    </form>
</x-layout>
