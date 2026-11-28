<x-mail::message>
# {{ $daysLeft }} days left

**{{ $call->title }}**
{{ $call->funder }}

Deadline: **{{ $call->deadline->format('Y-m-d') }}**
@if ($call->max_amount_eur !== null)
Amount: up to €{{ number_format($call->max_amount_eur, 0, '.', ' ') }}
@endif
My status: {{ $call->application?->status->label() ?? 'not started' }}

<x-mail::button :url="route('calls.show', $call)">
Open in Grant Tracker
</x-mail::button>

Call page: {{ $call->url }}
</x-mail::message>
