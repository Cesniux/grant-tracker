<x-layout title="Dashboard">
    <h1 class="mb-6 text-2xl font-semibold">Dashboard</h1>

    <div class="mb-10 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="text-sm text-stone-600">Open calls I can apply for</p>
            <p class="text-3xl font-semibold">{{ $openCalls->count() }}</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="text-sm text-stone-600">Deadlines within {{ $soonDays }} days</p>
            <p class="text-3xl font-semibold">{{ $dueSoon->count() }}</p>
        </div>
        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="text-sm text-stone-600">Applications in progress</p>
            <p class="text-3xl font-semibold">{{ $inProgress->count() }}</p>
        </div>
    </div>

    <section class="mb-10">
        <h2 class="mb-3 text-lg font-semibold">Deadlines within {{ $soonDays }} days</h2>
        @if ($dueSoon->isEmpty())
            <p class="rounded-lg border border-dashed border-stone-300 bg-white p-4 text-sm text-stone-600">Nothing due in the next {{ $soonDays }} days.</p>
        @else
            <ul class="divide-y divide-stone-100 rounded-lg border border-stone-200 bg-white">
                @foreach ($dueSoon as $call)
                    <x-call-row :call="$call" />
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mb-10">
        <h2 class="mb-1 text-lg font-semibold">Applications in progress</h2>
        <p class="mb-3 text-sm text-stone-600">Preparing, or submitted and waiting for an answer.</p>
        @if ($inProgress->isEmpty())
            <p class="rounded-lg border border-dashed border-stone-300 bg-white p-4 text-sm text-stone-600">No applications in progress.</p>
        @else
            <ul class="divide-y divide-stone-100 rounded-lg border border-stone-200 bg-white">
                @foreach ($inProgress as $call)
                    <x-call-row :call="$call" />
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mb-10">
        <h2 class="mb-1 text-lg font-semibold">Other open calls I can apply for</h2>
        <p class="mb-3 text-sm text-stone-600">Deadline more than {{ $soonDays }} days away. Calls closed to private individuals, or marked “not for me”, are left out.</p>
        @if ($dueLater->isEmpty())
            <p class="rounded-lg border border-dashed border-stone-300 bg-white p-4 text-sm text-stone-600">None right now.</p>
        @else
            <ul class="divide-y divide-stone-100 rounded-lg border border-stone-200 bg-white">
                @foreach ($dueLater as $call)
                    <x-call-row :call="$call" />
                @endforeach
            </ul>
        @endif
    </section>

    @if ($expectedSoon->isNotEmpty())
        <section>
            <h2 class="mb-1 text-lg font-semibold">Expected in the next 3 months</h2>
            <p class="mb-3 text-sm text-stone-600">Not announced yet. Worth checking the funder’s page.</p>
            <ul class="divide-y divide-stone-100 rounded-lg border border-stone-200 bg-white text-sm">
                @foreach ($expectedSoon as $expectedCall)
                    <li class="flex flex-wrap items-start justify-between gap-x-6 gap-y-1 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('expected-calls.edit', $expectedCall) }}" class="font-medium underline">{{ $expectedCall->title }}</a>
                            <span class="block text-stone-500">{{ $expectedCall->funder }}</span>
                        </div>
                        <span @class(['shrink-0', 'text-amber-700' => $expectedCall->isOverdue()])>
                            {{ $expectedCall->expected_month->format('M Y') }}{{ $expectedCall->isOverdue() ? ' — should be out' : '' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>
