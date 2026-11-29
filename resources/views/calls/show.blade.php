@php($input = 'mt-1 w-full rounded-md border border-stone-300 px-3 py-2')
@php($application = $call->application)

<x-layout :title="$call->title">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-sm text-stone-500">{{ $call->funder }}</p>
            <h1 class="text-2xl font-semibold">{{ $call->title }}</h1>
            <a href="{{ $call->url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block break-all text-sm underline">{{ $call->url }}</a>
        </div>
        <a href="{{ route('calls.edit', $call) }}" class="rounded-md border border-stone-900 px-4 py-2 text-sm font-medium hover:bg-stone-100">Edit call</a>
    </div>

    <dl class="mb-8 grid grid-cols-2 gap-4 rounded-lg border border-stone-200 bg-white p-4 text-sm sm:grid-cols-5">
        <div>
            <dt class="text-stone-500">Deadline</dt>
            <dd class="font-medium">{{ $call->deadline->format('Y-m-d') }}</dd>
            <dd class="text-stone-500">
                @if ($call->isPastDeadline())
                    closed
                @else
                    {{ (int) today()->diffInDays($call->deadline) === 0 ? 'today' : 'in '.(int) today()->diffInDays($call->deadline).' days' }}
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-stone-500">Amount</dt>
            <dd class="font-medium">{{ $call->max_amount_eur !== null ? 'up to €'.number_format($call->max_amount_eur, 0, '.', ' ') : '—' }}</dd>
        </div>
        <div>
            <dt class="text-stone-500">Region</dt>
            <dd class="font-medium">{{ $call->region->label() }}</dd>
        </div>
        <div>
            <dt class="text-stone-500">Fits</dt>
            <dd class="font-medium">{{ $call->projects->map->label()->join(', ') ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-stone-500">Individuals</dt>
            <dd class="font-medium">{{ $call->individuals_eligible->label() }}</dd>
        </div>
        @if ($call->notes)
            <div class="col-span-2 sm:col-span-5">
                <dt class="text-stone-500">Notes</dt>
                <dd class="whitespace-pre-line">{{ $call->notes }}</dd>
            </div>
        @endif
    </dl>

    <section class="rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-4 text-xl font-semibold">My application</h2>

        <form method="POST" action="{{ route('calls.application.update', $call) }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')

            <div>
                <label for="status" class="block text-sm font-medium">Status</label>
                <select id="status" name="status" required class="{{ $input }}">
                    @unless ($application)
                        <option value="" disabled @selected(old('status') === null)>Choose…</option>
                    @endunless
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $application?->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="budget_eur" class="block text-sm font-medium">Budget (€)</label>
                <input id="budget_eur" name="budget_eur" type="number" min="0" step="1" value="{{ old('budget_eur', $application?->budget_eur) }}" class="{{ $input }}">
                @error('budget_eur') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="application_notes" class="block text-sm font-medium">Notes</label>
                <textarea id="application_notes" name="notes" rows="5" class="{{ $input }}">{{ old('notes', $application?->notes) }}</textarea>
                @error('notes') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Save application</button>
            </div>
        </form>

        <div class="mt-8 border-t border-stone-200 pt-6">
            <h3 class="mb-3 font-semibold">Files</h3>

            @if ($application)
                @if ($application->files->isEmpty())
                    <p class="mb-4 text-sm text-stone-600">No files yet.</p>
                @else
                    <ul class="mb-4 divide-y divide-stone-100 rounded-md border border-stone-200 text-sm">
                        @foreach ($application->files as $file)
                            <li class="flex items-center justify-between gap-4 px-3 py-2">
                                <a href="{{ route('application-files.show', $file) }}" class="min-w-0 truncate underline">{{ $file->original_name }}</a>
                                <span class="flex shrink-0 items-center gap-4">
                                    <span class="text-stone-500">{{ $file->readableSize() }}</span>
                                    <form method="POST" action="{{ route('application-files.destroy', $file) }}" onsubmit="return confirm('Remove this file?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-700 underline">Remove</button>
                                    </form>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if (config('app.demo_mode'))
                    <p class="text-sm text-stone-600">File uploads are turned off in the demo.</p>
                @else
                <form method="POST" action="{{ route('calls.application.files.store', $call) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="file" name="file" required class="text-sm">
                    <button type="submit" class="rounded-md border border-stone-900 px-3 py-1.5 text-sm font-medium hover:bg-stone-100">Attach</button>
                </form>
                <p class="mt-2 text-xs text-stone-500">PDF, Word, spreadsheets, text or images. Up to 20 MB.</p>
                @endif
            @else
                <p class="text-sm text-stone-600">Save the application first, then you can attach files.</p>
            @endif
            @error('file') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
    </section>

    <p class="mt-6"><a href="{{ route('calls.index') }}" class="text-sm underline">← All calls</a></p>
</x-layout>
