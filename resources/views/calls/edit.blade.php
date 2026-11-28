<x-layout title="Edit call">
    <h1 class="mb-6 text-2xl font-semibold">Edit call</h1>

    <form method="POST" action="{{ route('calls.update', $call) }}" class="rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('calls._form')

        <div class="mt-6 flex items-center gap-4">
            <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Save changes</button>
            <a href="{{ route('calls.index') }}" class="text-sm underline">Cancel</a>
        </div>
    </form>

    <form method="POST" action="{{ route('calls.destroy', $call) }}" class="mt-4" onsubmit="return confirm('Delete this call?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-sm text-red-700 underline">Delete call</button>
    </form>
</x-layout>
