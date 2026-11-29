<x-layout title="Log in">
    <div class="mx-auto mt-12 max-w-sm">
        <h1 class="mb-6 text-2xl font-semibold">Log in</h1>

        @if (config('app.demo_mode'))
            <p class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                This is a demo with made-up calls. Log in as <strong>demo@example.com</strong>
                with the password <strong>{{ config('app.demo_password') }}</strong>.
                Changes are wiped every night.
            </p>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4 rounded-lg border border-stone-200 bg-white p-6">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2">
                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>

            <button type="submit" class="w-full rounded-md bg-stone-900 px-4 py-2 font-medium text-white hover:bg-stone-700">
                Log in
            </button>
        </form>
    </div>
</x-layout>
