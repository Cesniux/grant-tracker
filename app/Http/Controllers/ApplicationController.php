<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplicationRequest;
use App\Models\Call;
use Illuminate\Http\RedirectResponse;

/**
 * My application to a call. Each call has at most one; it is created the first time it is saved.
 */
class ApplicationController extends Controller
{
    public function update(ApplicationRequest $request, Call $call): RedirectResponse
    {
        $call->application()->updateOrCreate([], $request->validated());

        return redirect()->route('calls.show', $call)->with('status', 'Application saved.');
    }
}
