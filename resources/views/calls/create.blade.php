<x-layout title="Add call">
    <h1 class="mb-6 text-2xl font-semibold">Add call</h1>

    <form method="POST" action="{{ route('calls.store') }}" class="rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @include('calls._form')

        <div class="mt-6 flex items-center gap-4">
            <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Save call</button>
            <a href="{{ route('calls.index') }}" class="text-sm underline">Cancel</a>
        </div>
    </form>
</x-layout>
