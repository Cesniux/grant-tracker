<?php

namespace App\Http\Controllers;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Http\Requests\CallRequest;
use App\Models\Call;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CallController extends Controller
{
    /**
     * List the user's calls, soonest deadline first. Calls closed to private individuals are hidden unless asked for.
     */
    public function index(Request $request): View
    {
        $showIneligible = $request->boolean('show_ineligible');

        $calls = $request->user()->calls()
            ->when(! $showIneligible, fn ($query) => $query->excludingIneligible())
            ->orderBy('deadline')
            ->get();

        return view('calls.index', [
            'calls' => $calls,
            'showIneligible' => $showIneligible,
        ]);
    }

    public function create(): View
    {
        return view('calls.create', $this->formOptions() + ['call' => new Call]);
    }

    public function store(CallRequest $request): RedirectResponse
    {
        $request->user()->calls()->create($request->validated());

        return redirect()->route('calls.index')->with('status', 'Call added.');
    }

    public function edit(Call $call): View
    {
        Gate::authorize('update', $call);

        return view('calls.edit', $this->formOptions() + ['call' => $call]);
    }

    public function update(CallRequest $request, Call $call): RedirectResponse
    {
        Gate::authorize('update', $call);

        $call->update($request->validated());

        return redirect()->route('calls.index')->with('status', 'Call saved.');
    }

    public function destroy(Call $call): RedirectResponse
    {
        Gate::authorize('delete', $call);

        $call->delete();

        return redirect()->route('calls.index')->with('status', 'Call deleted.');
    }

    /**
     * @return array{regions: array<Region>, eligibilities: array<Eligibility>, projects: array<Project>}
     */
    private function formOptions(): array
    {
        return [
            'regions' => Region::cases(),
            'eligibilities' => Eligibility::cases(),
            'projects' => Project::cases(),
        ];
    }
}
