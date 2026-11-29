@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}Grant Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    @if (config('app.demo_mode'))
        <div class="bg-sky-900 px-4 py-1.5 text-center text-xs text-white">Demo: all funders and calls here are made up. Data resets every night.</div>
    @endif
    @auth
        <header class="border-b border-stone-200 bg-white">
            <nav class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3">
                <a href="{{ route('dashboard') }}" class="font-semibold">Grant Tracker</a>
                <div class="flex items-center gap-4 text-sm">
                    <a href="{{ route('dashboard') }}" @class(['font-medium underline' => request()->routeIs('dashboard')])>Dashboard</a>
                    <a href="{{ route('calls.index') }}" @class(['font-medium underline' => request()->routeIs('calls.*', 'expected-calls.*')])>Calls</a>
                    <span class="hidden text-stone-500 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-stone-600 hover:text-stone-900">Log out</button>
                    </form>
                </div>
            </nav>
        </header>
    @endauth

    <main class="mx-auto max-w-5xl px-4 py-8">
        @if (session('status'))
            <p class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800" role="status">
                {{ session('status') }}
            </p>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
