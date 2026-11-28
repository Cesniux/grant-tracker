<?php

namespace App\Http\Requests;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a funding call, whether typed into the form or sent to the API.
 */
class CallRequest extends FormRequest
{
    /**
     * Ownership is checked by CallPolicy in the controller; any signed-in user may submit.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'funder' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'deadline' => ['required', 'date_format:Y-m-d'],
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
