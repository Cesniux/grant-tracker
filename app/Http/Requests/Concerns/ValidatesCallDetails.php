<?php

namespace App\Http\Requests\Concerns;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use Illuminate\Validation\Rule;

/**
 * Rules shared by announced calls and expected calls.
 */
trait ValidatesCallDetails
{
    /**
     * @return array<string, array<mixed>>
     */
    protected function callDetailRules(): array
    {
        return [
            'funder' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'max_amount_eur' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'region' => ['required', Rule::enum(Region::class)],
            'individuals_eligible' => ['required', Rule::enum(Eligibility::class)],
            'projects' => ['present', 'array'],
            'projects.*' => ['distinct', Rule::enum(Project::class)],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * Unticked checkboxes send nothing, so treat a missing project list as empty.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('projects')) {
            $this->merge(['projects' => []]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.url' => 'The link must be a full web address starting with http:// or https://.',
        ];
    }
}
