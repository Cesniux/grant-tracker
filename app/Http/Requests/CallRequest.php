<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCallDetails;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an announced funding call, whether typed into the form or sent to the API.
 */
class CallRequest extends FormRequest
{
    use ValidatesCallDetails;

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
        return $this->callDetailRules() + [
            'url' => ['required', 'url:http,https', 'max:2048'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'expected_call_id' => [
                'nullable',
                'integer',
                Rule::exists('expected_calls', 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }
}
