<?php

namespace App\Http\Controllers;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Http\Requests\ExpectedCallRequest;
use App\Models\ExpectedCall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Calls I expect to be announced later. They are listed in their own section on the calls page.
 */
class ExpectedCallController extends Controller
{
    public function create(): View
    {
        return view('expected-calls.create', $this->formOptions() + ['expectedCall' => new ExpectedCall]);
    }

    public function store(ExpectedCallRequest $request): RedirectResponse
    {
        $request->user()->expectedCalls()->create($request->expectedCallData());

        return redirect()->to(route('calls.index').'#expected')->with('status', 'Expected call added.');
    }

    public function edit(ExpectedCall $expectedCall): View
    {
        Gate::authorize('update', $expectedCall);

        return view('expected-calls.edit', $this->formOptions() + ['expectedCall' => $expectedCall]);
    }

    public function update(ExpectedCallRequest $request, ExpectedCall $expectedCall): RedirectResponse
    {
        Gate::authorize('update', $expectedCall);

        $expectedCall->update($request->expectedCallData());

        return redirect()->to(route('calls.index').'#expected')->with('status', 'Expected call saved.');
    }

    public function destroy(ExpectedCall $expectedCall): RedirectResponse
    {
        Gate::authorize('delete', $expectedCall);

        $expectedCall->delete();

        return redirect()->to(route('calls.index').'#expected')->with('status', 'Expected call deleted.');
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
