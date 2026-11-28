<x-layout title="Edit expected call">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold">Edit expected call</h1>
        <a href="{{ route('calls.create', ['expected_call' => $expectedCall]) }}" class="rounded-md border border-stone-900 px-4 py-2 text-sm font-medium hover:bg-stone-100">
            It’s announced — add as call
        </a>
    </div>

    <form method="POST" action="{{ route('expected-calls.update', $expectedCall) }}" class="rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('expected-calls._form')

        <div class="mt-6 flex items-center gap-4">
            <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Save changes</button>
            <a href="{{ route('calls.index') }}#expected" class="text-sm underline">Cancel</a>
        </div>
    </form>

    <form method="POST" action="{{ route('expected-calls.destroy', $expectedCall) }}" class="mt-4" onsubmit="return confirm('Delete this expected call?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-sm text-red-700 underline">Delete expected call</button>
    </form>
</x-layout>
