@php($input = 'mt-1 w-full rounded-md border border-stone-300 px-3 py-2')

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="funder" class="block text-sm font-medium">Funder</label>
        <input id="funder" name="funder" value="{{ old('funder', $call->funder) }}" required class="{{ $input }}">
        @error('funder') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="title" class="block text-sm font-medium">Call name</label>
        <input id="title" name="title" value="{{ old('title', $call->title) }}" required class="{{ $input }}">
        @error('title') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="url" class="block text-sm font-medium">Link</label>
        <input id="url" name="url" type="url" value="{{ old('url', $call->url) }}" required placeholder="https://" class="{{ $input }}">
        @error('url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="deadline" class="block text-sm font-medium">Deadline</label>
        <input id="deadline" name="deadline" type="date" value="{{ old('deadline', $call->deadline?->format('Y-m-d')) }}" required class="{{ $input }}">
        @error('deadline') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="max_amount_eur" class="block text-sm font-medium">Maximum amount (€)</label>
        <input id="max_amount_eur" name="max_amount_eur" type="number" min="0" step="1" value="{{ old('max_amount_eur', $call->max_amount_eur) }}" class="{{ $input }}">
        @error('max_amount_eur') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="region" class="block text-sm font-medium">Region</label>
        <select id="region" name="region" required class="{{ $input }}">
            @foreach ($regions as $region)
                <option value="{{ $region->value }}" @selected(old('region', $call->region?->value) === $region->value)>{{ $region->label() }}</option>
            @endforeach
        </select>
        @error('region') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="individuals_eligible" class="block text-sm font-medium">Open to private individuals?</label>
        <select id="individuals_eligible" name="individuals_eligible" required class="{{ $input }}">
            @foreach ($eligibilities as $eligibility)
                <option value="{{ $eligibility->value }}" @selected(old('individuals_eligible', $call->individuals_eligible?->value ?? 'unclear') === $eligibility->value)>{{ $eligibility->label() }}</option>
            @endforeach
        </select>
        @error('individuals_eligible') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <fieldset class="sm:col-span-2">
        <legend class="text-sm font-medium">Fits which projects</legend>
        @php($selectedProjects = old('projects', $call->projects?->map->value->all() ?? []))
        <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2">
            @foreach ($projects as $project)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="projects[]" value="{{ $project->value }}" @checked(in_array($project->value, $selectedProjects, true))>
                    {{ $project->label() }}
                </label>
            @endforeach
        </div>
        @error('projects') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        @error('projects.*') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </fieldset>

    <div class="sm:col-span-2">
        <label for="notes" class="block text-sm font-medium">Notes</label>
        <textarea id="notes" name="notes" rows="4" class="{{ $input }}">{{ old('notes', $call->notes) }}</textarea>
        @error('notes') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
</div>
