<x-layout title="Add expected call">
    <h1 class="mb-2 text-2xl font-semibold">Add expected call</h1>
    <p class="mb-6 text-sm text-stone-600">A call you think will be announced later, like a yearly programme. No deadline yet.</p>

    <form method="POST" action="{{ route('expected-calls.store') }}" class="rounded-lg border border-stone-200 bg-white p-6">
        @csrf
        @include('expected-calls._form')

        <div class="mt-6 flex items-center gap-4">
            <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Save expected call</button>
            <a href="{{ route('calls.index') }}#expected" class="text-sm underline">Cancel</a>
        </div>
    </form>
</x-layout>
