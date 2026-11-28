<x-layout title="Calls">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold">Funding calls</h1>
        <a href="{{ route('calls.create') }}" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">
            Add call
        </a>
    </div>

    <p class="mb-4 text-sm text-stone-600">
        @if ($showIneligible)
            Showing all calls, including ones closed to private individuals.
            <a href="{{ route('calls.index') }}" class="underline">Hide those</a>
        @else
            Calls closed to private individuals are hidden.
            <a href="{{ route('calls.index', ['show_ineligible' => 1]) }}" class="underline">Show them</a>
        @endif
    </p>

    @if ($calls->isEmpty())
        <p class="rounded-lg border border-dashed border-stone-300 bg-white p-8 text-center text-stone-600">
            No calls yet. <a href="{{ route('calls.create') }}" class="underline">Add the first one.</a>
        </p>
    @else
        <ul class="space-y-3 sm:hidden">
            @foreach ($calls as $call)
                <li @class(['rounded-lg border border-stone-200 bg-white p-4', 'text-stone-400' => $call->isPastDeadline()])>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('calls.show', $call) }}" class="font-medium underline">{{ $call->title }}</a>
                            <p class="text-sm text-stone-500">{{ $call->funder }}</p>
                        </div>
                        <a href="{{ route('calls.edit', $call) }}" class="shrink-0 text-sm underline">Edit</a>
                    </div>
                    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <dt class="text-stone-500">Deadline</dt>
                        <dd>{{ $call->deadline->format('Y-m-d') }}{{ $call->isPastDeadline() ? ' (closed)' : '' }}</dd>
                        <dt class="text-stone-500">Amount</dt>
                        <dd>{{ $call->max_amount_eur !== null ? 'up to €'.number_format($call->max_amount_eur, 0, '.', ' ') : '—' }}</dd>
                        <dt class="text-stone-500">Region</dt>
                        <dd>{{ $call->region->label() }}</dd>
                        <dt class="text-stone-500">Fits</dt>
                        <dd>{{ $call->projects->map->label()->join(', ') ?: '—' }}</dd>
                        <dt class="text-stone-500">Individuals</dt>
                        <dd>{{ $call->individuals_eligible->label() }}</dd>
                        <dt class="text-stone-500">Status</dt>
                        <dd>{{ $call->application?->status->label() ?? '—' }}</dd>
                    </dl>
                </li>
            @endforeach
        </ul>

        <div class="hidden overflow-x-auto rounded-lg border border-stone-200 bg-white sm:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-100 text-xs uppercase tracking-wide text-stone-600">
                    <tr>
                        <th class="px-4 py-3">Deadline</th>
                        <th class="px-4 py-3">Call</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Region</th>
                        <th class="px-4 py-3">Fits</th>
                        <th class="px-4 py-3">Individuals</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($calls as $call)
                        <tr @class(['text-stone-400' => $call->isPastDeadline()])>
                            <td class="whitespace-nowrap px-4 py-3">
                                {{ $call->deadline->format('Y-m-d') }}
                                @if ($call->isPastDeadline())
                                    <span class="block text-xs">closed</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('calls.show', $call) }}" class="font-medium underline">{{ $call->title }}</a>
                                <span class="block text-stone-500">{{ $call->funder }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                {{ $call->max_amount_eur !== null ? 'up to €'.number_format($call->max_amount_eur, 0, '.', ' ') : '—' }}
                            </td>
                            <td class="px-4 py-3">{{ $call->region->label() }}</td>
                            <td class="px-4 py-3">{{ $call->projects->map->label()->join(', ') ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $call->individuals_eligible->label() }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $call->application?->status->label() ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('calls.edit', $call) }}" class="underline">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <section id="expected" class="mt-12">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold">Expected, not announced yet</h2>
            <a href="{{ route('expected-calls.create') }}" class="rounded-md border border-stone-900 px-4 py-2 text-sm font-medium hover:bg-stone-100">
                Add expected call
            </a>
        </div>
        <p class="mb-4 text-sm text-stone-600">Calls I think will open in the next year or two. When one is announced, open it and choose “It’s announced”.</p>

        @if ($expectedCalls->isEmpty())
            <p class="rounded-lg border border-dashed border-stone-300 bg-white p-6 text-center text-stone-600">Nothing expected yet.</p>
        @else
            <ul class="divide-y divide-stone-100 rounded-lg border border-stone-200 bg-white">
                @foreach ($expectedCalls as $expectedCall)
                    <li class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2 px-4 py-3 text-sm">
                        <div class="w-28 shrink-0">
                            <span class="font-medium">{{ $expectedCall->expected_month->format('M Y') }}</span>
                            @if ($expectedCall->isOverdue())
                                <span class="block text-xs text-amber-700">should be out — check</span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            @if ($expectedCall->url)
                                <a href="{{ $expectedCall->url }}" target="_blank" rel="noopener noreferrer" class="font-medium underline">{{ $expectedCall->title }}</a>
                            @else
                                <span class="font-medium">{{ $expectedCall->title }}</span>
                            @endif
                            <span class="block text-stone-500">
                                {{ $expectedCall->funder }} · {{ $expectedCall->region->label() }}
                                @if ($expectedCall->max_amount_eur !== null)
                                    · up to €{{ number_format($expectedCall->max_amount_eur, 0, '.', ' ') }}
                                @endif
                            </span>
                            <span class="block text-stone-500">
                                Fits: {{ $expectedCall->projects->map->label()->join(', ') ?: '—' }}
                                · Individuals: {{ $expectedCall->individuals_eligible->label() }}
                            </span>
                        </div>
                        <a href="{{ route('expected-calls.edit', $expectedCall) }}" class="shrink-0 underline">Edit</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layout>
