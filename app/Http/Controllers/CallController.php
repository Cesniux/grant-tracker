<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Http\Requests\CallRequest;
use App\Models\Call;
use App\Models\ExpectedCall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            ->with('application')
            ->orderBy('deadline')
            ->get();

        $expectedCalls = $request->user()->expectedCalls()
            ->when(! $showIneligible, fn ($query) => $query->excludingIneligible())
            ->orderBy('expected_month')
            ->get();

        return view('calls.index', [
            'calls' => $calls,
            'expectedCalls' => $expectedCalls,
            'showIneligible' => $showIneligible,
        ]);
    }

    /**
     * Show the add form. With ?expected_call=ID the form starts filled in from that expected call.
     */
    public function create(Request $request): View
    {
        $call = new Call;
        $expectedCall = null;

        if ($request->filled('expected_call')) {
            $expectedCall = ExpectedCall::query()->findOrFail($request->integer('expected_call'));
            Gate::authorize('view', $expectedCall);

            $call->fill($expectedCall->only([
                'funder', 'title', 'url', 'max_amount_eur', 'region', 'individuals_eligible', 'projects', 'notes',
            ]));
        }

        return view('calls.create', $this->formOptions() + ['call' => $call, 'expectedCall' => $expectedCall]);
    }

    /**
     * Save a new call. If it came from an expected call, that expected call is removed in the same step.
     */
    public function store(CallRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $request->user()->calls()->create($request->safe()->except('expected_call_id'));

            if ($request->filled('expected_call_id')) {
                $request->user()->expectedCalls()->whereKey($request->integer('expected_call_id'))->delete();
            }
        });

        return redirect()->route('calls.index')->with('status', 'Call added.');
    }

    /**
     * One call with my application to it: status, budget, notes and files.
     */
    public function show(Call $call): View
    {
        Gate::authorize('view', $call);

        $call->load('application.files');

        return view('calls.show', [
            'call' => $call,
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function edit(Call $call): View
    {
        Gate::authorize('update', $call);

        return view('calls.edit', $this->formOptions() + ['call' => $call]);
    }

    public function update(CallRequest $request, Call $call): RedirectResponse
    {
        Gate::authorize('update', $call);

        $call->update($request->safe()->except('expected_call_id'));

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
