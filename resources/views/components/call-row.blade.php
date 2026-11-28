@props(['call'])
@php($daysLeft = (int) today()->diffInDays($call->deadline, false))

<li class="flex flex-wrap items-start justify-between gap-x-6 gap-y-1 px-4 py-3 text-sm">
    <div class="min-w-0 flex-1">
        <a href="{{ route('calls.show', $call) }}" class="font-medium underline">{{ $call->title }}</a>
        <span class="block text-stone-500">
            {{ $call->funder }}
            @if ($call->max_amount_eur !== null)
                · up to €{{ number_format($call->max_amount_eur, 0, '.', ' ') }}
            @endif
            · {{ $call->projects->map->label()->join(', ') ?: 'no project set' }}
        </span>
    </div>
    <div class="shrink-0 text-right">
        <span class="block font-medium">{{ $call->deadline->format('Y-m-d') }}</span>
        <span @class([
            'block text-xs',
            'text-red-700' => $daysLeft >= 0 && $daysLeft <= 3,
            'text-stone-500' => $daysLeft > 3 || $daysLeft < 0,
        ])>
            @if ($daysLeft < 0)
                closed
            @elseif ($daysLeft === 0)
                today
            @else
                in {{ $daysLeft }} {{ $daysLeft === 1 ? 'day' : 'days' }}
            @endif
            @if ($call->application)
                · {{ $call->application->status->label() }}
            @endif
        </span>
    </div>
</li>
